<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\PurchaseService;

/** Purchase invoices (payables), supplier payment vouchers. */
final class PurchaseController extends Controller
{
    /** Supplier debts: every company you buy from with what you owe; click one for its statement. */
    public function index(): void
    {
        $q = trim((string) input('q', ''));
        $show = input('show') === 'all' ? 'all' : 'owing';
        $rows = array_values(array_filter(Supplier::list($q, 'all'), fn ($r) => (int) $r['invoices'] > 0 || (float) $r['owed'] > 0));
        $owing = array_values(array_filter($rows, fn ($r) => (float) $r['owed'] > 0));
        $this->view('purchases/debts', [
            'title'   => 'Supplier debts',
            'q'       => $q,
            'show'    => $show,
            'rows'    => $show === 'all' ? $rows : $owing,
            'counts'  => ['owing' => count($owing), 'all' => count($rows)],
            'totals'  => [
                'owed'    => array_sum(array_column($rows, 'owed')),
                'overdue' => array_sum(array_column($rows, 'overdue')),
                'paid'    => array_sum(array_column($rows, 'paid')),
            ],
        ]);
    }

    public function show(int $id): void
    {
        $p = Purchase::find($id) ?? $this->notFound('Invoice not found.');
        $this->view('purchases/show', [
            'title'    => 'Purchase ' . $p['purchase_no'],
            'p'        => $p,
            'items'    => Purchase::items($id),
            'payments' => Purchase::payments($id),
            'methods'  => PaymentMethod::all(true),
        ]);
    }

    public function pay(int $id): void
    {
        $p = Purchase::find($id) ?? $this->notFound('Invoice not found.');
        $branchId = $this->requireBranch('/purchases/' . $id);
        try {
            $pid = PurchaseService::pay((int) $p['supplier_id'], $branchId, (int) input('method_id', 0), input('amount', 0),
                (string) input('reference', ''), (string) input('notes', ''), $id);
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/purchases/' . $id);
            return;
        }
        flash('success', 'Payment recorded.');
        redirect('/purchases/' . $id . '?voucher=' . $pid);
    }

    /** Popup: ask for the reason before voiding an invoice. */
    public function voidForm(int $id): void
    {
        $p = Purchase::find($id) ?? $this->notFound('Invoice not found.');
        $this->view('purchases/void', [
            'title'  => 'Void purchase invoice',
            'kind'   => 'invoice',
            'number' => $p['purchase_no'],
            'amount' => $p['total'],
            'action' => url('/purchases/' . $id . '/void'),
            'back'   => url('/suppliers/' . (int) $p['supplier_id'] . '/statement'),
            'note'   => 'The invoice is cancelled and its goods are taken back out of stock. Only possible when nothing has been paid on it.',
        ]);
    }

    public function void(int $id): void
    {
        $p = Purchase::find($id) ?? $this->notFound('Invoice not found.');
        // From the statement popup: always return to the statement.
        $to = is_modal_request() ? '/suppliers/' . (int) $p['supplier_id'] . '/statement' : '/purchases/' . $id;
        $reason = trim((string) input('reason', ''));
        if (mb_strlen($reason) < 3) {
            flash('error', 'A reason is required.');
            redirect($to);
        }
        try {
            PurchaseService::voidPurchase($id, $reason);
        } catch (\DomainException | \RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect($to);
            return;
        }
        flash('success', 'Purchase invoice ' . $p['purchase_no'] . ' voided and the goods taken back out of stock.');
        redirect($to);
    }

    /** Popup: ask for the reason before voiding a payment voucher. */
    public function voidPaymentForm(int $id): void
    {
        $pay = DB::fetch('SELECT * FROM supplier_payments WHERE id = ?', [$id]) ?? $this->notFound('Payment not found.');
        $this->view('purchases/void', [
            'title'  => 'Void payment',
            'kind'   => 'payment',
            'number' => $pay['voucher_no'],
            'amount' => $pay['amount'],
            'action' => url('/supplier-payments/' . $id . '/void'),
            'back'   => url('/suppliers/' . (int) $pay['supplier_id'] . '/statement'),
            'note'   => 'The payment is cancelled and the amount is owed to the supplier again.',
        ]);
    }

    public function voidPayment(int $id): void
    {
        $pay = DB::fetch('SELECT * FROM supplier_payments WHERE id = ?', [$id]) ?? $this->notFound('Payment not found.');
        if (is_modal_request()) {
            // From the statement popup: come back to the statement.
            $reason = trim((string) input('reason', ''));
            $to = '/suppliers/' . (int) $pay['supplier_id'] . '/statement';
            try {
                if (mb_strlen($reason) < 3) {
                    throw new \DomainException('A reason is required to void a payment.');
                }
                PurchaseService::voidPayment($id, $reason);
                flash('success', 'Payment ' . $pay['voucher_no'] . ' voided. The amount is owed again.');
            } catch (\DomainException $e) {
                flash('error', $e->getMessage());
            }
            redirect($to);
        }
        $reason = trim((string) input('reason', ''));
        if (mb_strlen($reason) < 3) {
            flash('error', 'A reason is required to void a payment.');
            redirect('/suppliers/' . (int) $pay['supplier_id']);
        }
        try {
            PurchaseService::voidPayment($id, $reason);
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/suppliers/' . (int) $pay['supplier_id']);
            return;
        }
        flash('success', 'Payment ' . $pay['voucher_no'] . ' voided. The amount is owed again.');
        redirect('/suppliers/' . (int) $pay['supplier_id']);
    }

    /** Printable purchase invoice record (A4). */
    public function print(int $id): void
    {
        $p = Purchase::find($id) ?? $this->notFound('Invoice not found.');
        $branch = Branch::find((int) $p['branch_id']);
        $this->view('purchases/print', [
            'p' => $p, 'items' => Purchase::items($id), 'payments' => Purchase::payments($id), 'branch' => $branch,
            'logo' => Branch::logoFor($branch), 'shopName' => Setting::get('shop_name', ''),
            'supplier' => Supplier::find((int) $p['supplier_id']),
        ], null);
    }

    /** Printable payment voucher (A5). */
    public function voucher(int $id): void
    {
        $pay = DB::fetch(
            'SELECT sp.*, m.name AS method_name, u.full_name AS paid_by_name, s.name AS supplier_name, s.phone AS supplier_phone,
                    s.contact_person, b.name AS branch_name
             FROM supplier_payments sp JOIN payment_methods m ON m.id = sp.payment_method_id JOIN suppliers s ON s.id = sp.supplier_id
             JOIN branches b ON b.id = sp.branch_id LEFT JOIN users u ON u.id = sp.paid_by WHERE sp.id = ?',
            [$id]
        ) ?? $this->notFound('Payment not found.');
        $alloc = DB::fetchAll(
            'SELECT a.amount, pu.purchase_no, pu.supplier_invoice_no, pu.invoice_date, pu.total, pu.balance
             FROM supplier_payment_allocations a JOIN purchases pu ON pu.id = a.purchase_id WHERE a.supplier_payment_id = ? ORDER BY pu.invoice_date',
            [$id]
        );
        $branch = Branch::find((int) $pay['branch_id']);
        $this->view('purchases/voucher', [
            'pay' => $pay, 'alloc' => $alloc, 'branch' => $branch, 'logo' => Branch::logoFor($branch),
            'shopName' => Setting::get('shop_name', ''),
            'stillOwed' => (float) DB::value("SELECT COALESCE(SUM(balance), 0) FROM purchases WHERE supplier_id = ? AND status IN ('unpaid','partial')", [$pay['supplier_id']]),
        ], null);
    }
}
