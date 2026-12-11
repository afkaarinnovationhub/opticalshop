<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\SaleService;

/**
 * "Receive balance": everyone who still owes money (open invoices), and a
 * small popup per invoice to collect a payment.
 */
final class PaymentController extends Controller
{
    public function index(): void
    {
        $q = trim((string) input('q', ''));
        $branchId = Auth::branchId();
        [$rows, $summary] = Sale::openInvoices($branchId, $q);
        $this->view('payments/index', [
            'title'     => 'Receive balance',
            'q'         => $q,
            'rows'      => $rows,
            'summary'   => $summary,
            'elsewhere' => ($q !== '' && $branchId) ? Sale::otherBranchBalance($q, $branchId) : 0.0,
        ]);
    }

    /** Popup: collect money on one open invoice. */
    public function receive(int $saleId): void
    {
        $branchId = $this->requireBranch('/payments');
        $s = Sale::find($saleId) ?? $this->notFound('Sale not found.');
        if ((int) $s['branch_id'] !== $branchId) {
            $this->forbidden('This invoice belongs to another branch. Its balance can only be collected at that branch.');
        }
        $this->view('payments/receive', [
            'title'   => 'Receive payment',
            's'       => $s,
            'methods' => PaymentMethod::all(true),
        ]);
    }

    public function store(int $saleId): void
    {
        $branchId = $this->requireBranch('/payments');
        $sale = Sale::find($saleId) ?? $this->notFound('Sale not found.');
        try {
            SaleService::receivePayment($saleId, $branchId, (int) input('method_id', 0), input('amount', 0), (string) input('reference', ''));
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
            // Inside the popup, show the payment form again with the message.
            back(is_modal_request() ? '/payments/' . $saleId : '/sales/' . $saleId);
            return;
        }
        $fresh = Sale::find($saleId);
        flash('success', 'Payment of ' . money(input('amount')) . ' received for ' . $sale['invoice_no']
            . ((float) $fresh['balance'] > 0 ? '. Balance left: ' . money($fresh['balance']) . '.' : '. Invoice fully paid.'));
        // Paying from a job page returns there (only job-order paths are accepted).
        $ret = (string) input('return_to', '');
        if (preg_match('#^/job-orders/\d+$#', $ret)) {
            redirect($ret);
        }
        // Popup on "Receive balance": show the receipt in the same popup.
        if (is_modal_request()) {
            header('X-Modal-Receipt: ' . $saleId);
            header('X-Modal-Title: ' . rawurlencode('Receipt · ' . $sale['invoice_no']));
            echo '<div data-modal-fragment></div>';
            exit;
        }
        // Full page (e.g. the sale page): back to it, receipt opens in a popup there.
        \App\Core\Session::flash('receipt', ['id' => $saleId, 'title' => 'Receipt · ' . $sale['invoice_no'], 'autoprint' => true]);
        back('/payments');
    }
}
