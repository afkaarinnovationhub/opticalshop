<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database as DB;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Product;

/**
 * Purchase invoices (what we owe suppliers) and supplier payments.
 * All money maths in integer cents; every write in one DB transaction.
 *
 *  createPurchase()  goods received from a supplier: stock up + payable (+ optional payment now)
 *  createOpening()   debt that existed before the system (no stock)
 *  pay()             payment voucher; allocated to one invoice or oldest-first across invoices
 *  voidPurchase()    Admin; only when nothing has been paid; stock taken back out
 *  voidPayment()     Admin; payment reversed from the invoices it settled
 */
final class PurchaseService
{
    private static function fail(string $m): void
    {
        throw new \DomainException($m);
    }

    private static function c($v): int
    {
        return (int) round(((float) $v) * 100);
    }

    private static function m(int $c): string
    {
        return number_format($c / 100, 2, '.', '');
    }

    private static function status(int $totalC, int $paidC): string
    {
        return SaleService::statusFor($totalC, $paidC);
    }

    private static function date(?string $d, string $label, bool $required): ?string
    {
        $d = trim((string) $d);
        if ($d === '') {
            if ($required) {
                self::fail("$label is required.");
            }
            return null;
        }
        $o = \DateTime::createFromFormat('Y-m-d', $d);
        if (!$o || $o->format('Y-m-d') !== $d) {
            self::fail("$label is not a valid date.");
        }
        return $d;
    }

    private static function number(int $branchId, string $seq, string $prefix): string
    {
        $code = (string) DB::value('SELECT code FROM branches WHERE id = ?', [$branchId]);
        $year = (int) date('Y');
        return sprintf('%s-%s-%d-%05d', $prefix, $code, $year, Branch::nextSequence($branchId, $seq, $year));
    }

    private static function supplier(int $id): array
    {
        $s = DB::fetch('SELECT * FROM suppliers WHERE id = ?', [$id]);
        if (!$s) {
            self::fail('Choose a supplier.');
        }
        if (!$s['active']) {
            self::fail('This supplier is inactive.');
        }
        return $s;
    }

    /**
     * $lines = [['product_id'=>, 'qty'=>, 'cost'=>], ...]
     * $meta  = supplier_invoice_no, invoice_date, due_date, discount, notes, update_cost
     * $pay   = ['method_id'=>, 'amount'=>, 'reference'=>] or null
     */
    public static function createPurchase(int $branchId, int $supplierId, array $lines, array $meta, ?array $pay): int
    {
        return DB::transaction(function () use ($branchId, $supplierId, $lines, $meta, $pay) {
            $sup = self::supplier($supplierId);
            $invDate = self::date($meta['invoice_date'] ?? date('Y-m-d'), 'Invoice date', true);
            $due = self::date($meta['due_date'] ?? '', 'Due date', false);
            if ($due && $due < $invDate) {
                self::fail('Due date cannot be before the invoice date.');
            }

            $rows = [];
            foreach ($lines as $l) {
                $p = Product::find((int) ($l['product_id'] ?? 0));
                if (!$p || !$p['track_stock']) {
                    continue;
                }
                $qty = filter_var($l['qty'] ?? null, FILTER_VALIDATE_INT);
                if ($qty === false || $qty < 1 || $qty > 100000) {
                    self::fail('Quantity for "' . $p['name'] . '" must be a whole number of at least 1.');
                }
                $costC = self::c($l['cost'] ?? $p['cost_price']);
                if ($costC < 0) {
                    self::fail('Cost for "' . $p['name'] . '" cannot be negative.');
                }
                $rows[] = ['p' => $p, 'qty' => $qty, 'costC' => $costC, 'totalC' => $costC * $qty];
            }
            if (!$rows) {
                self::fail('Add at least one product.');
            }

            $subC = array_sum(array_column($rows, 'totalC'));
            $discC = self::c($meta['discount'] ?? 0);
            if ($discC < 0 || $discC > $subC) {
                self::fail('Invoice discount must be between 0 and the subtotal.');
            }
            $totalC = $subC - $discC;
            $no = self::number($branchId, 'purchase', 'PUR');

            $id = DB::insert('purchases', [
                'branch_id'           => $branchId,
                'supplier_id'         => $supplierId,
                'purchase_no'         => $no,
                'type'                => 'purchase',
                'supplier_invoice_no' => mb_substr(trim((string) ($meta['supplier_invoice_no'] ?? '')), 0, 60) ?: null,
                'invoice_date'        => $invDate,
                'due_date'            => $due,
                'subtotal'            => self::m($subC),
                'discount'            => self::m($discC),
                'total'               => self::m($totalC),
                'paid'                => '0.00',
                'balance'             => self::m($totalC),
                'status'              => self::status($totalC, 0),
                'notes'               => mb_substr(trim((string) ($meta['notes'] ?? '')), 0, 500) ?: null,
                'created_by'          => Auth::id(),
            ]);

            foreach ($rows as $r) {
                DB::insert('purchase_items', [
                    'purchase_id' => $id,
                    'product_id'  => (int) $r['p']['id'],
                    'item_name'   => $r['p']['name'],
                    'sku'         => $r['p']['sku'],
                    'quantity'    => $r['qty'],
                    'unit_cost'   => self::m($r['costC']),
                    'line_total'  => self::m($r['totalC']),
                ]);
                Stock::move($branchId, (int) $r['p']['id'], 'stock_in', $r['qty'], $sup['name'] . ' · ' . $no, 'purchase', $id, $r['costC'] / 100);
                if (!empty($meta['update_cost']) && $r['costC'] !== self::c($r['p']['cost_price'])) {
                    Product::update((int) $r['p']['id'], ['cost_price' => self::m($r['costC'])]);
                    AuditLog::log('product.price', 'product', (int) $r['p']['id'], [
                        'cost_price' => [$r['p']['cost_price'], self::m($r['costC'])], 'name' => $r['p']['name'], 'via' => $no,
                    ]);
                }
            }

            AuditLog::log('purchase.create', 'purchase', $id, ['purchase_no' => $no, 'supplier' => $sup['name'], 'total' => self::m($totalC)], $branchId);

            if ($pay && self::c($pay['amount'] ?? 0) > 0) {
                self::pay($supplierId, $branchId, (int) ($pay['method_id'] ?? 0), $pay['amount'], (string) ($pay['reference'] ?? ''), 'Paid on receipt', $id);
            }
            return $id;
        });
    }

    /** Debt owed before the system started (no items, no stock). */
    public static function createOpening(int $branchId, int $supplierId, $amount, ?string $date, ?string $notes): int
    {
        return DB::transaction(function () use ($branchId, $supplierId, $amount, $date, $notes) {
            $sup = self::supplier($supplierId);
            $c = self::c($amount);
            if ($c <= 0) {
                self::fail('Opening balance must be greater than 0.');
            }
            $no = self::number($branchId, 'purchase', 'PUR');
            $id = DB::insert('purchases', [
                'branch_id' => $branchId, 'supplier_id' => $supplierId, 'purchase_no' => $no, 'type' => 'opening',
                'invoice_date' => self::date($date ?: date('Y-m-d'), 'Date', true),
                'subtotal' => self::m($c), 'discount' => '0.00', 'total' => self::m($c), 'paid' => '0.00', 'balance' => self::m($c),
                'status' => 'unpaid', 'notes' => mb_substr((string) ($notes ?: 'Opening balance (owed before the system)'), 0, 500),
                'created_by' => Auth::id(),
            ]);
            AuditLog::log('purchase.opening', 'purchase', $id, ['purchase_no' => $no, 'supplier' => $sup['name'], 'amount' => self::m($c)], $branchId);
            return $id;
        });
    }

    /**
     * Pay a supplier. With $purchaseId: that invoice only. Without: oldest open invoices first.
     * Returns the payment (voucher) id.
     */
    public static function pay(int $supplierId, int $branchId, int $methodId, $amount, string $reference = '', string $notes = '', ?int $purchaseId = null): int
    {
        return DB::transaction(function () use ($supplierId, $branchId, $methodId, $amount, $reference, $notes, $purchaseId) {
            $sup = DB::fetch('SELECT * FROM suppliers WHERE id = ?', [$supplierId]) ?? self::fail('Supplier not found.');
            $method = DB::fetch('SELECT * FROM payment_methods WHERE id = ? AND active = 1', [$methodId]);
            if (!$method) {
                self::fail('Choose a valid payment method.');
            }
            $amtC = self::c($amount);
            if ($amtC <= 0) {
                self::fail('Enter an amount greater than 0.');
            }

            $sql = "SELECT * FROM purchases WHERE supplier_id = ? AND status IN ('unpaid','partial') AND balance > 0";
            $p = [$supplierId];
            if ($purchaseId) {
                $sql .= ' AND id = ?';
                $p[] = $purchaseId;
            }
            $open = DB::fetchAll($sql . ' ORDER BY invoice_date, id FOR UPDATE', $p);
            $owedC = array_sum(array_map(fn ($r) => self::c($r['balance']), $open));
            if ($owedC <= 0) {
                self::fail($purchaseId ? 'This invoice is already fully paid.' : 'Nothing is owed to this supplier.');
            }
            if ($amtC > $owedC) {
                self::fail('Amount is more than what is owed (' . money($owedC / 100) . ').');
            }

            $voucher = self::number($branchId, 'supplier_payment', 'PV');
            $pid = DB::insert('supplier_payments', [
                'branch_id' => $branchId, 'supplier_id' => $supplierId, 'voucher_no' => $voucher, 'payment_method_id' => $methodId,
                'amount' => self::m($amtC), 'reference' => mb_substr(trim($reference), 0, 100) ?: null,
                'notes' => mb_substr(trim($notes), 0, 255) ?: null, 'paid_by' => Auth::id(),
            ]);

            $left = $amtC;
            foreach ($open as $inv) {
                if ($left <= 0) {
                    break;
                }
                $balC = self::c($inv['balance']);
                $use = min($balC, $left);
                DB::insert('supplier_payment_allocations', ['supplier_payment_id' => $pid, 'purchase_id' => (int) $inv['id'], 'amount' => self::m($use)]);
                $paidC = self::c($inv['paid']) + $use;
                $totC = self::c($inv['total']);
                DB::update('purchases', (int) $inv['id'], ['paid' => self::m($paidC), 'balance' => self::m($totC - $paidC), 'status' => self::status($totC, $paidC)]);
                $left -= $use;
            }

            AuditLog::log('supplier.payment', 'supplier_payment', $pid, [
                'voucher' => $voucher, 'supplier' => $sup['name'], 'amount' => self::m($amtC), 'method' => $method['name'],
            ], $branchId);
            return $pid;
        });
    }

    public static function voidPurchase(int $purchaseId, string $reason): void
    {
        DB::transaction(function () use ($purchaseId, $reason) {
            $pu = DB::fetch('SELECT * FROM purchases WHERE id = ? FOR UPDATE', [$purchaseId]) ?? self::fail('Invoice not found.');
            if ($pu['status'] === 'void') {
                self::fail('This invoice is already void.');
            }
            if (self::c($pu['paid']) > 0) {
                self::fail('This invoice has payments. Void those payment vouchers first.');
            }
            foreach (DB::fetchAll('SELECT * FROM purchase_items WHERE purchase_id = ?', [$purchaseId]) as $it) {
                // Fails with a clear message if the goods were already sold.
                Stock::move((int) $pu['branch_id'], (int) $it['product_id'], 'adjustment', -(int) $it['quantity'],
                    'Void purchase ' . $pu['purchase_no'], 'purchase', $purchaseId, (float) $it['unit_cost']);
            }
            DB::update('purchases', $purchaseId, [
                'status' => 'void', 'balance' => '0.00', 'void_reason' => mb_substr($reason, 0, 255),
                'voided_by' => Auth::id(), 'voided_at' => date('Y-m-d H:i:s'),
            ]);
            AuditLog::log('purchase.void', 'purchase', $purchaseId, ['purchase_no' => $pu['purchase_no'], 'total' => $pu['total'], 'reason' => $reason], (int) $pu['branch_id']);
        });
    }

    public static function voidPayment(int $paymentId, string $reason): void
    {
        DB::transaction(function () use ($paymentId, $reason) {
            $pay = DB::fetch('SELECT * FROM supplier_payments WHERE id = ? FOR UPDATE', [$paymentId]) ?? self::fail('Payment not found.');
            if ($pay['status'] === 'void') {
                self::fail('This payment is already void.');
            }
            foreach (DB::fetchAll('SELECT * FROM supplier_payment_allocations WHERE supplier_payment_id = ?', [$paymentId]) as $a) {
                $inv = DB::fetch('SELECT * FROM purchases WHERE id = ? FOR UPDATE', [$a['purchase_id']]);
                $paidC = self::c($inv['paid']) - self::c($a['amount']);
                $totC = self::c($inv['total']);
                DB::update('purchases', (int) $inv['id'], ['paid' => self::m($paidC), 'balance' => self::m($totC - $paidC), 'status' => self::status($totC, $paidC)]);
            }
            DB::update('supplier_payments', $paymentId, [
                'status' => 'void', 'void_reason' => mb_substr($reason, 0, 255), 'voided_by' => Auth::id(), 'voided_at' => date('Y-m-d H:i:s'),
            ]);
            AuditLog::log('supplier.payment_void', 'supplier_payment', $paymentId, ['voucher' => $pay['voucher_no'], 'amount' => $pay['amount'], 'reason' => $reason], (int) $pay['branch_id']);
        });
    }
}
