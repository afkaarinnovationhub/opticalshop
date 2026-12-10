<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Models\AuditLog;
use App\Models\Product;
use App\Services\Stock;

/** Stock-in (receive goods), manual adjustments, movement ledger, low stock. */
final class StockController extends Controller
{
    public function inForm(): void
    {
        $this->requireBranch('/products');
        $pre = null;
        if ($id = (int) input('product', 0)) {
            $p = Product::find($id);
            if ($p && $p['track_stock']) {
                $pre = ['id' => (int) $p['id'], 'sku' => $p['sku'], 'name' => $p['name'], 'cost_price' => (float) $p['cost_price'],
                        'quantity' => Stock::quantity((int) Auth::branchId(), $id)];
            }
        }
        $this->view('stock/in', [
            'title'       => 'Receive goods',
            'preselected' => $pre,
            'suppliers'   => \App\Models\Supplier::options(),
            'supplierId'  => (int) input('supplier', 0),
            'methods'     => \App\Models\PaymentMethod::all(true),
        ]);
    }

    public function inStore(): void
    {
        $branchId = $this->requireBranch('/stock/in');
        $items = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];
        $reference = mb_substr(trim((string) input('reference', '')), 0, 200);
        $updateCost = (bool) input('update_cost');

        // With a supplier: record a purchase invoice (stock + what we owe + optional payment now).
        if ($supplierId = (int) input('supplier_id', 0)) {
            try {
                $id = \App\Services\PurchaseService::createPurchase($branchId, $supplierId, array_map(fn ($it) => [
                    'product_id' => $it['product_id'] ?? 0, 'qty' => $it['qty'] ?? 0, 'cost' => $it['cost'] ?? null,
                ], $items), [
                    'supplier_invoice_no' => input('supplier_invoice_no', ''),
                    'invoice_date'        => input('invoice_date', date('Y-m-d')),
                    'due_date'            => input('due_date', ''),
                    'discount'            => input('discount', 0),
                    'notes'               => $reference,
                    'update_cost'         => $updateCost,
                ], ['method_id' => input('pay_method_id', 0), 'amount' => input('pay_amount', 0), 'reference' => input('pay_reference', '')]);
            } catch (\DomainException | \RuntimeException $e) {
                flash('error', $e->getMessage());
                redirect('/stock/in?supplier=' . $supplierId);
                return;
            }
            flash('success', 'Purchase invoice saved and stock received.');
            redirect('/purchases/' . $id);
        }

        $lines = [];
        foreach ($items as $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            $qty = filter_var($it['qty'] ?? '', FILTER_VALIDATE_INT);
            $cost = is_numeric($it['cost'] ?? null) ? round((float) $it['cost'], 2) : null;
            $p = $pid ? Product::find($pid) : null;
            if (!$p || !$p['track_stock']) {
                continue;
            }
            if ($qty === false || $qty < 1 || $qty > 100000) {
                flash('error', 'Quantity for "' . $p['name'] . '" must be a whole number of at least 1.');
                redirect('/stock/in');
            }
            if ($cost !== null && $cost < 0) {
                flash('error', 'Cost for "' . $p['name'] . '" cannot be negative.');
                redirect('/stock/in');
            }
            $lines[] = [$p, $qty, $cost];
        }
        if (!$lines) {
            flash('error', 'Add at least one product to receive.');
            redirect('/stock/in');
        }

        DB::transaction(function () use ($lines, $branchId, $reference, $updateCost) {
            foreach ($lines as [$p, $qty, $cost]) {
                Stock::move($branchId, (int) $p['id'], 'stock_in', $qty, $reference ?: 'Goods received', null, null, $cost ?? (float) $p['cost_price']);
                if ($updateCost && $cost !== null && abs($cost - (float) $p['cost_price']) > 0.001) {
                    Product::update((int) $p['id'], ['cost_price' => number_format($cost, 2, '.', '')]);
                    AuditLog::log('product.price', 'product', (int) $p['id'], ['cost_price' => [$p['cost_price'], number_format($cost, 2, '.', '')], 'name' => $p['name'], 'via' => 'stock_in']);
                }
            }
        });
        $units = array_sum(array_map(fn ($l) => $l[1], $lines));
        flash('success', 'Received ' . count($lines) . ' product(s), ' . $units . ' unit(s).');
        redirect('/stock/movements?type=stock_in');
    }

    public function adjustForm(): void
    {
        $this->requireBranch('/products');
        $p = null;
        $qty = null;
        if ($id = (int) input('product', 0)) {
            $p = Product::find($id);
            $qty = $p ? Stock::quantity((int) Auth::branchId(), $id) : null;
        }
        $this->view('stock/adjust', ['title' => 'Adjust stock', 'product' => $p, 'current' => $qty]);
    }

    public function adjustStore(): void
    {
        $branchId = $this->requireBranch('/stock/adjust');
        $p = Product::find((int) input('product_id', 0));
        if (!$p || !$p['track_stock']) {
            flash('error', 'Choose a stock-tracked product.');
            redirect('/stock/adjust');
        }
        $back = '/stock/adjust?product=' . (int) $p['id'];
        $mode = (string) input('mode', '');
        $amount = filter_var(input('quantity', ''), FILTER_VALIDATE_INT);
        $reason = trim((string) input('reason', ''));

        if (!in_array($mode, ['add', 'remove', 'set'], true) || $amount === false || $amount < 0 || $amount > 100000) {
            flash('error', 'Enter a valid whole-number quantity.');
            redirect($back);
        }
        if (mb_strlen($reason) < 3) {
            flash('error', 'A reason is required for every adjustment (e.g. "Broken in workshop", "Stock count").');
            redirect($back);
        }

        try {
            $result = DB::transaction(function () use ($branchId, $p, $mode, $amount, $reason) {
                // Lock the row first so "set to" is computed from the true current value.
                DB::query('INSERT IGNORE INTO branch_stock (branch_id, product_id, quantity) VALUES (?, ?, 0)', [$branchId, $p['id']]);
                $current = (int) DB::value('SELECT quantity FROM branch_stock WHERE branch_id = ? AND product_id = ? FOR UPDATE', [$branchId, $p['id']]);
                $delta = match ($mode) {
                    'add'    => $amount,
                    'remove' => -$amount,
                    'set'    => $amount - $current,
                };
                if ($delta === 0) {
                    return [$current, $current, 0];
                }
                $new = Stock::move($branchId, (int) $p['id'], 'adjustment', $delta, $reason);
                return [$current, $new, $delta];
            });
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect($back);
            return;
        }

        [$before, $after, $delta] = $result;
        if ($delta === 0) {
            flash('info', 'No change: stock is already ' . $after . '.');
            redirect($back);
        }
        AuditLog::log('stock.adjust', 'product', (int) $p['id'], [
            'name' => $p['name'], 'before' => $before, 'after' => $after, 'change' => $delta, 'reason' => $reason,
        ], $branchId);
        flash('success', sprintf('Stock for %s changed from %d to %d.', $p['name'], $before, $after));
        redirect('/products/' . (int) $p['id']);
    }

    public function movements(): void
    {
        $f = [
            'product' => (int) input('product', 0) ?: '',
            'type'    => (string) input('type', ''),
            'from'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('from', '')) ? input('from') : '',
            'to'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('to', '')) ? input('to') : '',
            'q'       => (string) input('q', ''),
        ];
        [$rows, $pager] = Stock::movements(Auth::branchId(), $f);
        $this->view('stock/movements', [
            'title'     => 'Stock movements',
            'movements' => $rows,
            'pager'     => $pager,
            'f'         => $f,
            'product'   => $f['product'] ? Product::find((int) $f['product']) : null,
        ]);
    }

    public function low(): void
    {
        $this->view('stock/low', ['title' => 'Low stock', 'rows' => Stock::lowStock(Auth::branchId())]);
    }
}
