<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\SaleService;

/** "Receive balance": find open invoices by invoice no / phone and collect money. */
final class PaymentController extends Controller
{
    public function index(): void
    {
        $q = trim((string) input('q', ''));
        $branchId = \App\Core\Auth::branchId();
        $this->view('payments/index', [
            'title'   => 'Receive balance',
            'q'       => $q,
            'results' => $q !== '' ? Sale::outstanding($q, $branchId) : [],
            'elsewhere' => ($q !== '' && $branchId) ? Sale::otherBranchBalance($q, $branchId) : 0.0,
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
            back('/sales/' . $saleId);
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
        redirect('/sales/' . $saleId . '/receipt?autoprint=1');
    }
}
