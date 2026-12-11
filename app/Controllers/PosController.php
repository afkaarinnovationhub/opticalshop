<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Customer;
use App\Models\Exam;
use App\Models\PaymentMethod;
use App\Services\Prescription;
use App\Services\SaleService;

/** Point of sale screen. */
final class PosController extends Controller
{
    public function index(): void
    {
        $this->requireBranch('/');

        // Restore the cart after a failed submit, or preselect a customer/exam from a link.
        $restore = Session::getFlash('pos_payload');
        $preCustomer = null;
        $preExam = (int) input('exam_id', 0) ?: null;
        $cid = (int) ($restore['customer_id'] ?? input('customer_id', 0));
        if ($cid && ($c = Customer::find($cid))) {
            $preCustomer = self::customerJson($c);
        }

        // Rebuild cart lines (names, prices, stock) from product ids after a failed submit.
        $cart = [];
        foreach ((array) ($restore['items'] ?? []) as $it) {
            $p = \App\Models\Product::find((int) ($it['product_id'] ?? 0));
            if ($p && $p['active']) {
                $cart[] = [
                    'id' => (int) $p['id'], 'sku' => $p['sku'], 'name' => $p['name'], 'price' => (float) $p['sale_price'],
                    'qty' => max(1, (int) ($it['qty'] ?? 1)), 'discount' => (float) ($it['discount'] ?? 0),
                    'stock' => \App\Services\Stock::quantity((int) \App\Core\Auth::branchId(), (int) $p['id']), 'track' => (bool) $p['track_stock'],
                ];
            }
        }

        $this->view('pos/index', [
            'title'    => 'POS',
            'methods'  => PaymentMethod::all(true),
            'categories' => \App\Models\Category::all(true),
            'restore'  => $restore,
            'cart'     => $cart,
            'customer' => $preCustomer,
            'examId'   => $restore['exam_id'] ?? $preExam,
        ]);
    }

    public function store(): void
    {
        $branchId = $this->requireBranch('/pos');
        $payload = json_decode((string) ($_POST['payload'] ?? ''), true);
        if (!is_array($payload)) {
            flash('error', 'The sale could not be read. Please try again.');
            redirect('/pos');
        }
        try {
            $saleId = SaleService::create($branchId, $payload);
        } catch (\DomainException | \RuntimeException $e) {
            Session::flash('pos_payload', $payload);
            flash('error', $e->getMessage());
            redirect('/pos');
            return;
        }
        // Stay on the POS: the receipt opens in a popup and prints (no page change).
        $sale = \App\Models\Sale::find($saleId);
        flash('success', 'Sale ' . $sale['invoice_no'] . ' completed.');
        \App\Core\Session::flash('receipt', ['id' => $saleId, 'title' => 'Receipt · ' . $sale['invoice_no'], 'autoprint' => true, 'newSale' => true]);
        redirect('/pos');
    }

    /** JSON: customer's prescriptions + unbilled exam fees, for the POS side panel. */
    public function customerInfo(int $id): void
    {
        $c = Customer::find($id) ?? $this->json(['error' => 'not found'], 404);
        $exams = array_map(fn ($e) => [
            'id'          => (int) $e['id'],
            'date'        => format_date($e['exam_date']),
            'summary'     => Prescription::summary($e),
            'doctor'      => $e['doctor_name'],
            'fee_due'     => $e['fee_status'] === 'charged' && !$e['fee_sale_id'] && (float) $e['fee_amount'] > 0,
            'fee_amount'  => (float) $e['fee_amount'],
        ], array_slice(Exam::forCustomer($id), 0, 10));
        $this->json([
            'customer' => self::customerJson($c),
            'exams'    => $exams,
            'balance'  => Customer::outstandingBalance($id),
        ]);
    }

    /** JSON: products for the POS grid (?category=ID&q=text). */
    public function products(): void
    {
        $rows = \App\Models\Product::forPos(\App\Core\Auth::branchId(), (int) input('category', 0) ?: null, trim((string) input('q', '')));
        $this->json(array_map(function ($r) {
            $attrs = $r['attributes'] ? (json_decode($r['attributes'], true) ?: []) : [];
            return [
                'id'          => (int) $r['id'],
                'sku'         => $r['sku'],
                'name'        => $r['name'],
                'detail'      => implode(' · ', array_filter([$r['brand'], $r['color'], $r['size']])),
                'lens'        => $r['is_lens'] ? \App\Models\Product::lensSummary($attrs) : '',
                'category'    => $r['category_name'],
                'sale_price'  => (float) $r['sale_price'],
                'quantity'    => (int) $r['quantity'],
                'track_stock' => (bool) $r['track_stock'],
                'is_lens'     => (bool) $r['is_lens'],
            ];
        }, $rows));
    }

    public static function customerJson(array $c): array
    {
        return [
            'id'    => (int) $c['id'],
            'code'  => $c['customer_code'],
            'name'  => $c['full_name'],
            'phone' => $c['phone'],
        ];
    }
}
