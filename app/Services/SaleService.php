<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database as DB;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\PaymentMethod;

/**
 * Sales & payments business rules. All money maths is done in integer cents.
 *
 *  - create():          new sale + items + stock out + optional first payments (one transaction)
 *  - receivePayment():  add a payment to an open sale (balance collection)
 *  - void():            Admin only; returns stock, frees the exam fee, keeps an audit trail
 *
 * Status: paid (balance 0) | partial (some paid) | unpaid (nothing paid) | void.
 */
final class SaleService
{
    /** Thrown for user-facing validation problems (message is safe to show). */
    public static function fail(string $msg): void
    {
        throw new \DomainException($msg);
    }

    private static function cents($v): int
    {
        return (int) round(((float) $v) * 100);
    }

    private static function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function statusFor(int $totalC, int $paidC): string
    {
        if ($paidC >= $totalC) {
            return 'paid';
        }
        return $paidC > 0 ? 'partial' : 'unpaid';
    }

    /**
     * $input = [
     *   'customer_id' => ?int, 'exam_id' => ?int, 'discount' => float, 'notes' => ?string,
     *   'items'    => [['product_id' => int, 'qty' => int, 'discount' => float], ...],
     *   'exam_fee' => bool   // add the attached exam's unbilled fee as a service line
     *   'payments' => [['method_id' => int, 'amount' => float, 'reference' => ?string], ...],
     * ]
     * Returns the new sale id. Throws \DomainException with a readable message on bad input.
     */
    public static function create(int $branchId, array $input): int
    {
        return DB::transaction(function () use ($branchId, $input) {
            $customerId = (int) ($input['customer_id'] ?? 0) ?: null;
            if ($customerId && !DB::value('SELECT 1 FROM customers WHERE id = ? AND deleted_at IS NULL', [$customerId])) {
                self::fail('The selected customer no longer exists.');
            }

            // --- Prescription / exam fee ---------------------------------------
            $examId = (int) ($input['exam_id'] ?? 0) ?: null;
            $exam = null;
            if ($examId) {
                $exam = DB::fetch('SELECT * FROM exams WHERE id = ? FOR UPDATE', [$examId]);
                if (!$exam || (int) $exam['customer_id'] !== (int) $customerId) {
                    self::fail('The attached prescription does not belong to this customer.');
                }
            }

            // --- Lines ----------------------------------------------------------
            $lines = [];
            foreach ((array) ($input['items'] ?? []) as $it) {
                $pid = (int) ($it['product_id'] ?? 0);
                $qty = filter_var($it['qty'] ?? null, FILTER_VALIDATE_INT);
                $p = DB::fetch('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL', [$pid]);
                if (!$p) {
                    self::fail('A product in the cart no longer exists. Remove it and try again.');
                }
                if (!$p['active']) {
                    self::fail("\"{$p['name']}\" is inactive and cannot be sold.");
                }
                if ($qty === false || $qty < 1 || $qty > 10000) {
                    self::fail("Quantity for \"{$p['name']}\" must be a whole number of at least 1.");
                }
                $priceC = self::cents($p['sale_price']); // price always comes from the product, never the browser
                $grossC = $priceC * $qty;
                $discC = self::cents($it['discount'] ?? 0);
                if ($discC < 0 || $discC > $grossC) {
                    self::fail("Discount on \"{$p['name']}\" must be between 0 and " . money($grossC / 100) . '.');
                }
                $lines[] = [
                    'product'  => $p,
                    'qty'      => $qty,
                    'priceC'   => $priceC,
                    'costC'    => self::cents($p['cost_price']),
                    'discC'    => $discC,
                    'totalC'   => $grossC - $discC,
                    'name'     => $p['name'],
                    'sku'      => $p['sku'],
                ];
            }

            $chargeFee = !empty($input['exam_fee']);
            if ($chargeFee) {
                if (!$exam) {
                    self::fail('Attach the prescription to charge its exam fee.');
                }
                if ($exam['fee_status'] !== 'charged' || $exam['fee_sale_id']) {
                    self::fail('This exam fee is waived or has already been billed.');
                }
                $feeC = self::cents($exam['fee_amount']);
                if ($feeC > 0) {
                    $lines[] = [
                        'product' => null, 'qty' => 1, 'priceC' => $feeC, 'costC' => 0, 'discC' => 0, 'totalC' => $feeC,
                        'name' => 'Eye exam fee (' . format_date($exam['exam_date']) . ')', 'sku' => null,
                    ];
                }
            }

            if (!$lines) {
                self::fail('The cart is empty.');
            }

            // --- Totals ---------------------------------------------------------
            $subtotalC = array_sum(array_column($lines, 'totalC'));
            $invDiscC = self::cents($input['discount'] ?? 0);
            if ($invDiscC < 0 || $invDiscC > $subtotalC) {
                self::fail('Invoice discount must be between 0 and the subtotal.');
            }
            $totalC = $subtotalC - $invDiscC;

            // --- Payments -------------------------------------------------------
            $payments = [];
            foreach ((array) ($input['payments'] ?? []) as $pay) {
                $amtC = self::cents($pay['amount'] ?? 0);
                if ($amtC === 0) {
                    continue;
                }
                if ($amtC < 0) {
                    self::fail('Payment amounts cannot be negative.');
                }
                $method = PaymentMethod::find((int) ($pay['method_id'] ?? 0));
                if (!$method || !$method['active']) {
                    self::fail('Choose a valid payment method for every payment.');
                }
                $payments[] = [$method, $amtC, mb_substr(trim((string) ($pay['reference'] ?? '')), 0, 100)];
            }
            $paidC = array_sum(array_map(fn ($p) => $p[1], $payments));
            if ($paidC > $totalC) {
                self::fail('Amount paid (' . money($paidC / 100) . ') is more than the total (' . money($totalC / 100) . '). Enter only what the sale needs; give change from the cash.');
            }
            $balanceC = $totalC - $paidC;
            if ($balanceC > 0 && !$customerId) {
                self::fail('A sale with a balance needs a customer (not Walk-in), so the balance can be collected later.');
            }

            // --- Save -----------------------------------------------------------
            $saleId = DB::insert('sales', [
                'branch_id'   => $branchId,
                'invoice_no'  => self::nextInvoiceNo($branchId),
                'customer_id' => $customerId,
                'exam_id'     => $examId,
                'subtotal'    => self::money($subtotalC),
                'discount'    => self::money($invDiscC),
                'total'       => self::money($totalC),
                'paid'        => self::money($paidC),
                'balance'     => self::money($balanceC),
                'status'      => self::statusFor($totalC, $paidC),
                'notes'       => mb_substr(trim((string) ($input['notes'] ?? '')), 0, 500) ?: null,
                'created_by'  => Auth::id(),
            ]);

            foreach ($lines as $l) {
                DB::insert('sale_items', [
                    'sale_id'    => $saleId,
                    'product_id' => $l['product']['id'] ?? null,
                    'item_name'  => mb_substr($l['name'], 0, 150),
                    'sku'        => $l['sku'],
                    'quantity'   => $l['qty'],
                    'unit_price' => self::money($l['priceC']),
                    'unit_cost'  => self::money($l['costC']),
                    'discount'   => self::money($l['discC']),
                    'line_total' => self::money($l['totalC']),
                ]);
                if ($l['product'] && $l['product']['track_stock']) {
                    Stock::move($branchId, (int) $l['product']['id'], 'sale', -$l['qty'], null, 'sale', $saleId, $l['costC'] / 100);
                }
            }

            foreach ($payments as [$method, $amtC, $ref]) {
                DB::insert('payments', [
                    'sale_id'           => $saleId,
                    'branch_id'         => $branchId,
                    'payment_method_id' => (int) $method['id'],
                    'amount'            => self::money($amtC),
                    'reference'         => $ref ?: null,
                    'received_by'       => Auth::id(),
                ]);
            }

            if ($chargeFee) {
                DB::update('exams', (int) $exam['id'], ['fee_sale_id' => $saleId]);
            }

            // Optional: job order for prescription glasses, in the same transaction.
            $job = $input['job'] ?? null;
            if (is_array($job) && !empty($job['create'])) {
                JobOrderService::create($saleId, $examId, (string) ($job['promised_date'] ?? ''), (string) ($job['notes'] ?? ''));
            }
            return $saleId;
        });
    }

    /** Invoice number per branch per year: MWO1-2026-000123. Must run inside the sale transaction. */
    public static function nextInvoiceNo(int $branchId): string
    {
        $code = (string) DB::value('SELECT code FROM branches WHERE id = ?', [$branchId]);
        $year = (int) date('Y');
        $n = Branch::nextSequence($branchId, 'invoice', $year);
        return sprintf('%s-%d-%06d', $code, $year, $n);
    }

    /** Collect money on an open sale. Returns the payment id. */
    public static function receivePayment(int $saleId, int $branchId, int $methodId, $amount, ?string $reference): int
    {
        return DB::transaction(function () use ($saleId, $branchId, $methodId, $amount, $reference) {
            $sale = DB::fetch('SELECT * FROM sales WHERE id = ? FOR UPDATE', [$saleId]);
            if (!$sale) {
                self::fail('Sale not found.');
            }
            if ($sale['status'] === 'void') {
                self::fail('This sale was voided; payments cannot be added.');
            }
            // Business rule: each branch collects only its own debts.
            if ((int) $sale['branch_id'] !== $branchId) {
                self::fail('This invoice belongs to another branch. Its balance can only be collected at that branch.');
            }
            $balC = self::cents($sale['balance']);
            $amtC = self::cents($amount);
            if ($balC <= 0) {
                self::fail('This invoice is already fully paid.');
            }
            if ($amtC <= 0) {
                self::fail('Enter an amount greater than 0.');
            }
            if ($amtC > $balC) {
                self::fail('Amount is more than the balance due (' . money($balC / 100) . ').');
            }
            $method = PaymentMethod::find($methodId);
            if (!$method || !$method['active']) {
                self::fail('Choose a valid payment method.');
            }
            $id = DB::insert('payments', [
                'sale_id'           => $saleId,
                'branch_id'         => $branchId,
                'payment_method_id' => $methodId,
                'amount'            => self::money($amtC),
                'reference'         => mb_substr(trim((string) $reference), 0, 100) ?: null,
                'received_by'       => Auth::id(),
            ]);
            $paidC = self::cents($sale['paid']) + $amtC;
            $totalC = self::cents($sale['total']);
            DB::update('sales', $saleId, [
                'paid'    => self::money($paidC),
                'balance' => self::money($totalC - $paidC),
                'status'  => self::statusFor($totalC, $paidC),
            ]);
            return $id;
        });
    }

    /** Void a sale (Admin): stock back to the sale's branch, exam fee released, audited. */
    public static function void(int $saleId, string $reason): void
    {
        DB::transaction(function () use ($saleId, $reason) {
            $sale = DB::fetch('SELECT * FROM sales WHERE id = ? FOR UPDATE', [$saleId]);
            if (!$sale) {
                self::fail('Sale not found.');
            }
            if ($sale['status'] === 'void') {
                self::fail('This sale is already void.');
            }
            $items = DB::fetchAll(
                'SELECT si.*, p.track_stock FROM sale_items si LEFT JOIN products p ON p.id = si.product_id WHERE si.sale_id = ?',
                [$saleId]
            );
            foreach ($items as $it) {
                if ($it['product_id'] && $it['track_stock']) {
                    Stock::move((int) $sale['branch_id'], (int) $it['product_id'], 'return', (int) $it['quantity'],
                        'Void ' . $sale['invoice_no'], 'sale', $saleId, (float) $it['unit_cost']);
                }
            }
            DB::query('UPDATE exams SET fee_sale_id = NULL WHERE fee_sale_id = ?', [$saleId]);
            JobOrderService::cancelForSale($saleId, $reason);
            DB::update('sales', $saleId, [
                'status'      => 'void',
                'void_reason' => mb_substr($reason, 0, 255),
                'voided_by'   => Auth::id(),
                'voided_at'   => date('Y-m-d H:i:s'),
            ]);
            AuditLog::log('sale.void', 'sale', $saleId, [
                'invoice' => $sale['invoice_no'], 'total' => $sale['total'], 'paid_to_refund' => $sale['paid'], 'reason' => $reason,
            ], (int) $sale['branch_id']);
        });
    }
}
