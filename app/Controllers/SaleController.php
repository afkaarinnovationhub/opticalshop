<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;

final class SaleController extends Controller
{
    public function index(): void
    {
        $f = [
            'q'      => (string) input('q', ''),
            'status' => (string) input('status', ''),
            'from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('from', '')) ? input('from') : date('Y-m-d'),
            'to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('to', '')) ? input('to') : date('Y-m-d'),
        ];
        if (input('all_dates')) {
            $f['from'] = $f['to'] = '';
        }
        [$sales, $pager, $totals] = Sale::list(Auth::branchId(), $f);
        $this->view('sales/index', ['title' => 'Sales', 'sales' => $sales, 'pager' => $pager, 'totals' => $totals, 'f' => $f]);
    }

    public function show(int $id): void
    {
        $sale = Sale::find($id) ?? $this->notFound('Sale not found.');
        $this->view('sales/show', [
            'title'    => 'Invoice ' . $sale['invoice_no'],
            'sale'     => $sale,
            'items'    => Sale::items($id),
            'payments' => Sale::payments($id),
            'jobs'     => \App\Models\JobOrder::forSale($id),
            'methods'  => PaymentMethod::all(true),
        ]);
    }

    /** Receipt: 80mm thermal (default) or ?format=a4 invoice. */
    public function receipt(int $id): void
    {
        $sale = Sale::find($id) ?? $this->notFound('Sale not found.');
        $branch = Branch::find((int) $sale['branch_id']);
        $data = [
            'sale'     => $sale,
            'items'    => Sale::items($id),
            'payments' => Sale::payments($id),
            'jobs'     => \App\Models\JobOrder::forSale($id),
            'branch'   => $branch,
            'logo'     => Branch::logoFor($branch),
            'shopName' => Setting::get('shop_name', 'Optical Shop'),
            'phones'   => implode(' / ', array_filter([$branch['phone'], $branch['phone2']])) ?: Setting::get('shop_phones', ''),
            'address'  => $branch['address'] ?: Setting::get('shop_address', ''),
            'footer'   => $branch['receipt_footer'] ?: Setting::get('receipt_footer', ''),
            'auto'     => (bool) input('autoprint'),
            'fromPos'  => input('from') === 'pos',
            'embed'    => (bool) input('embed'), // shown inside the app popup: no toolbar
        ];
        $this->view(input('format') === 'a4' ? 'sales/invoice_a4' : 'sales/receipt', $data, null);
    }

    public function void(int $id): void
    {
        $sale = Sale::find($id) ?? $this->notFound('Sale not found.');
        $reason = trim((string) input('reason', ''));
        if (mb_strlen($reason) < 3) {
            flash('error', 'A reason is required to void a sale.');
            redirect('/sales/' . $id);
        }
        try {
            SaleService::void($id, $reason);
        } catch (\DomainException | \RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/sales/' . $id);
            return;
        }
        $msg = 'Invoice ' . $sale['invoice_no'] . ' voided and stock returned.';
        if ((float) $sale['paid'] > 0) {
            $msg .= ' Refund ' . money($sale['paid']) . ' to the customer.';
        }
        flash('success', $msg);
        redirect('/sales/' . $id);
    }
}
