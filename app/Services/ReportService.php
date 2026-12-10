<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database as DB;

/**
 * All reports. Each returns the same shape so one view and one CSV exporter serve them all:
 *   ['columns' => [key => [label, type]], 'rows' => [...], 'totals' => [key => value] | null, 'note' => ?string]
 * Types: text | int | money | pct | date.
 *
 * Void sales are always excluded. Branch: null = all branches (Admin only).
 */
final class ReportService
{
    /** key => [title, description, roles allowed, uses date range] */
    public const REPORTS = [
        'sales'       => ['Sales summary', 'Invoices, discounts, net sales, paid and balance per day or month.', ['admin', 'cashier'], true],
        'payments'    => ['Payments by method', 'Money received in the period by Cash, EVC Plus, eDahab, Bank…', ['admin', 'cashier'], true],
        'users'       => ['Sales by user', 'Invoices created and payments received per staff member.', ['admin', 'cashier'], true],
        'outstanding' => ['Outstanding balances', 'Customers who still owe money (as of now).', ['admin', 'cashier'], false],
        'best'        => ['Best sellers', 'Top products or categories by quantity and revenue.', ['admin', 'cashier'], true],
        'stock'       => ['Stock report', 'Current quantity and value per product (as of now).', ['admin', 'cashier'], false],
        'movements'   => ['Stock movement history', 'Every stock change in the period.', ['admin', 'cashier'], true],
        'exams'       => ['Exams per doctor', 'Exams done, exam fees charged vs waived, billed vs not yet billed.', ['admin', 'doctor', 'cashier'], true],
        'payables'    => ['Owed to suppliers', 'What you still owe each supplier, with overdue amounts (as of now).', ['admin'], false],
        'purchases'   => ['Purchases by supplier', 'Goods bought and payments made per supplier in the period.', ['admin'], true],
        'profit'      => ['Profit report', 'Revenue − cost price per product or category (uses cost at time of sale).', ['admin'], true],
    ];

    public static function allowed(string $key): bool
    {
        return isset(self::REPORTS[$key]) && in_array(Auth::role(), self::REPORTS[$key][2], true);
    }

    /** Run report $key with filters: from, to, branch (?int), group, by. */
    public static function run(string $key, array $f): array
    {
        return match ($key) {
            'sales'       => self::sales($f),
            'payments'    => self::payments($f),
            'users'       => self::users($f),
            'outstanding' => self::outstanding($f),
            'best'        => self::best($f),
            'stock'       => self::stock($f),
            'movements'   => self::movements($f),
            'exams'       => self::exams($f),
            'profit'      => self::profit($f),
            'payables'    => self::payables($f),
            'purchases'   => self::purchasesBySupplier($f),
        };
    }

    // ------------------------------------------------------------------ helpers

    /** WHERE fragment for a date column + optional branch column. */
    private static function scope(array $f, string $dateCol, ?string $branchCol, array &$p): string
    {
        $w = "$dateCol >= ? AND $dateCol <= ?";
        array_push($p, $f['from'] . ' 00:00:00', $f['to'] . ' 23:59:59');
        if ($branchCol && $f['branch']) {
            $w .= " AND $branchCol = ?";
            $p[] = $f['branch'];
        }
        return $w;
    }

    private static function sum(array $rows, array $keys): array
    {
        $t = [];
        foreach ($keys as $k) {
            $t[$k] = array_sum(array_map(fn ($r) => (float) $r[$k], $rows));
        }
        return $t;
    }

    // ------------------------------------------------------------------ reports

    private static function sales(array $f): array
    {
        $p = [];
        $fmt = ($f['group'] ?? 'day') === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $w = self::scope($f, 's.created_at', 's.branch_id', $p);
        $rows = DB::fetchAll(
            "SELECT DATE_FORMAT(s.created_at, '$fmt') AS period,
                    SUM(s.status <> 'void') AS invoices,
                    SUM(CASE WHEN s.status <> 'void' THEN (SELECT SUM(si.quantity * si.unit_price) FROM sale_items si WHERE si.sale_id = s.id) ELSE 0 END) AS gross,
                    SUM(CASE WHEN s.status <> 'void' THEN s.total ELSE 0 END) AS net,
                    SUM(CASE WHEN s.status <> 'void' THEN s.paid ELSE 0 END) AS paid,
                    SUM(CASE WHEN s.status <> 'void' THEN s.balance ELSE 0 END) AS balance,
                    SUM(s.status = 'void') AS voided
             FROM sales s WHERE $w GROUP BY period ORDER BY period",
            $p
        );
        foreach ($rows as &$r) {
            $r['discounts'] = (float) $r['gross'] - (float) $r['net'];
        }
        unset($r);
        return [
            'columns' => [
                'period' => [($f['group'] ?? 'day') === 'month' ? 'Month' : 'Day', 'text'],
                'invoices' => ['Invoices', 'int'], 'gross' => ['Gross', 'money'], 'discounts' => ['Discounts', 'money'],
                'net' => ['Net sales', 'money'], 'paid' => ['Paid on these invoices', 'money'], 'balance' => ['Still owed', 'money'],
                'voided' => ['Voided', 'int'],
            ],
            'rows'   => $rows,
            'totals' => ['period' => 'Total'] + self::sum($rows, ['invoices', 'gross', 'discounts', 'net', 'paid', 'balance', 'voided']),
            'note'   => 'Void invoices are excluded from all amounts. "Paid" includes later balance payments on these invoices.',
        ];
    }

    private static function payments(array $f): array
    {
        $p = [];
        $w = self::scope($f, 'p.created_at', 'p.branch_id', $p);
        $rows = DB::fetchAll(
            "SELECT m.name AS method, COUNT(*) AS payments, SUM(p.amount) AS amount
             FROM payments p JOIN sales s ON s.id = p.sale_id JOIN payment_methods m ON m.id = p.payment_method_id
             WHERE $w AND s.status <> 'void' GROUP BY m.id, m.name ORDER BY amount DESC",
            $p
        );
        $total = array_sum(array_column($rows, 'amount'));
        foreach ($rows as &$r) {
            $r['share'] = $total > 0 ? $r['amount'] / $total * 100 : 0;
        }
        unset($r);
        return [
            'columns' => ['method' => ['Method', 'text'], 'payments' => ['Payments', 'int'], 'amount' => ['Amount received', 'money'], 'share' => ['Share', 'pct']],
            'rows'    => $rows,
            'totals'  => ['method' => 'Total', 'payments' => array_sum(array_column($rows, 'payments')), 'amount' => $total, 'share' => $total > 0 ? 100 : 0],
            'note'    => 'Money actually received in the period (by payment date and the branch that received it). Payments on voided invoices are excluded.',
        ];
    }

    private static function users(array $f): array
    {
        $p1 = [];
        $w1 = self::scope($f, 's.created_at', 's.branch_id', $p1);
        $sales = DB::fetchAll(
            "SELECT s.created_by AS uid, COUNT(*) AS invoices, SUM(s.total) AS sales
             FROM sales s WHERE $w1 AND s.status <> 'void' GROUP BY s.created_by",
            $p1
        );
        $p2 = [];
        $w2 = self::scope($f, 'p.created_at', 'p.branch_id', $p2);
        $pays = DB::fetchAll(
            "SELECT p.received_by AS uid, COUNT(*) AS n, SUM(p.amount) AS received
             FROM payments p JOIN sales s ON s.id = p.sale_id WHERE $w2 AND s.status <> 'void' GROUP BY p.received_by",
            $p2
        );
        $by = [];
        foreach ($sales as $r) {
            $by[(int) $r['uid']] = ['invoices' => (int) $r['invoices'], 'sales' => (float) $r['sales'], 'received' => 0.0];
        }
        foreach ($pays as $r) {
            $by[(int) $r['uid']] = ($by[(int) $r['uid']] ?? ['invoices' => 0, 'sales' => 0.0]) + ['received' => 0.0];
            $by[(int) $r['uid']]['received'] = (float) $r['received'];
        }
        $names = $by ? array_column(DB::fetchAll('SELECT id, full_name, role FROM users WHERE id IN (' . implode(',', array_map('intval', array_keys($by))) . ')'), null, 'id') : [];
        $rows = [];
        foreach ($by as $uid => $v) {
            $rows[] = ['user' => $names[$uid]['full_name'] ?? '(deleted user)', 'role' => ucfirst($names[$uid]['role'] ?? ''), 'invoices' => $v['invoices'], 'sales' => $v['sales'], 'received' => $v['received']];
        }
        usort($rows, fn ($a, $b) => $b['sales'] <=> $a['sales']);
        return [
            'columns' => ['user' => ['User', 'text'], 'role' => ['Role', 'text'], 'invoices' => ['Invoices', 'int'], 'sales' => ['Sales total', 'money'], 'received' => ['Payments received', 'money']],
            'rows'    => $rows,
            'totals'  => ['user' => 'Total', 'role' => ''] + self::sum($rows, ['invoices', 'sales', 'received']),
        ];
    }

    private static function outstanding(array $f): array
    {
        $p = [];
        $b = '';
        if ($f['branch']) {
            $b = ' AND s.branch_id = ?';
            $p[] = $f['branch'];
        }
        $rows = DB::fetchAll(
            "SELECT c.customer_code AS code, c.full_name AS customer, c.phone, COUNT(*) AS invoices, SUM(s.balance) AS balance,
                    MIN(s.created_at) AS oldest, DATEDIFF(CURDATE(), MIN(s.created_at)) AS days
             FROM sales s JOIN customers c ON c.id = s.customer_id
             WHERE s.status IN ('partial','unpaid') AND s.balance > 0$b
             GROUP BY c.id, c.customer_code, c.full_name, c.phone ORDER BY balance DESC",
            $p
        );
        return [
            'columns' => ['code' => ['Code', 'text'], 'customer' => ['Customer', 'text'], 'phone' => ['Phone', 'text'], 'invoices' => ['Open invoices', 'int'],
                          'balance' => ['Balance owed', 'money'], 'oldest' => ['Oldest invoice', 'date'], 'days' => ['Days', 'int']],
            'rows'    => $rows,
            'totals'  => ['code' => 'Total', 'customer' => count($rows) . ' customers', 'phone' => ''] + self::sum($rows, ['invoices', 'balance']),
            'note'    => 'As of now (date range not applied).',
        ];
    }

    private static function best(array $f): array
    {
        $p = [];
        $w = self::scope($f, 's.created_at', 's.branch_id', $p);
        $byCat = ($f['by'] ?? 'product') === 'category';
        $key = $byCat ? "COALESCE(c.name, 'Services (exam fees)')" : "COALESCE(CONCAT(pr.sku, ' · ', pr.name), 'Eye exam fees')";
        $rows = DB::fetchAll(
            "SELECT $key AS item, " . ($byCat ? '' : "COALESCE(c.name, 'Services') AS category, ") . "
                    SUM(si.quantity) AS qty, SUM(si.line_total) AS revenue
             FROM sale_items si JOIN sales s ON s.id = si.sale_id
             LEFT JOIN products pr ON pr.id = si.product_id LEFT JOIN categories c ON c.id = pr.category_id
             WHERE $w AND s.status <> 'void' GROUP BY item" . ($byCat ? '' : ', category') . ' ORDER BY qty DESC, revenue DESC LIMIT 100',
            $p
        );
        $total = array_sum(array_column($rows, 'revenue'));
        foreach ($rows as &$r) {
            $r['share'] = $total > 0 ? $r['revenue'] / $total * 100 : 0;
        }
        unset($r);
        $cols = ['item' => [$byCat ? 'Category' : 'Product', 'text']];
        if (!$byCat) {
            $cols['category'] = ['Category', 'text'];
        }
        return [
            'columns' => $cols + ['qty' => ['Qty sold', 'int'], 'revenue' => ['Revenue', 'money'], 'share' => ['Share of revenue', 'pct']],
            'rows'    => $rows,
            'totals'  => ['item' => 'Total'] + ($byCat ? [] : ['category' => '']) + ['qty' => array_sum(array_column($rows, 'qty')), 'revenue' => $total, 'share' => $total > 0 ? 100 : 0],
            'note'    => 'Revenue after line discounts, before invoice discounts. Top 100.',
        ];
    }

    private static function stock(array $f): array
    {
        $showCost = Auth::isAdmin();
        $qty = $f['branch']
            ? '(SELECT COALESCE(SUM(quantity), 0) FROM branch_stock WHERE product_id = p.id AND branch_id = ' . (int) $f['branch'] . ')'
            : '(SELECT COALESCE(SUM(quantity), 0) FROM branch_stock WHERE product_id = p.id)';
        $rows = DB::fetchAll(
            "SELECT p.sku, p.name AS product, c.name AS category, $qty AS qty, p.reorder_level AS reorder,
                    p.cost_price, p.sale_price
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL AND p.track_stock = 1 ORDER BY c.sort_order, p.name"
        );
        foreach ($rows as &$r) {
            $r['cost_value'] = $r['qty'] * $r['cost_price'];
            $r['retail_value'] = $r['qty'] * $r['sale_price'];
            $r['status'] = $r['qty'] <= 0 ? 'Out' : (($r['reorder'] > 0 && $r['qty'] <= $r['reorder']) ? 'Low' : '');
        }
        unset($r);
        $cols = ['sku' => ['SKU', 'text'], 'product' => ['Product', 'text'], 'category' => ['Category', 'text'], 'qty' => ['Qty', 'int'],
                 'reorder' => ['Reorder level', 'int'], 'status' => ['Status', 'text']];
        if ($showCost) {
            $cols['cost_value'] = ['Value at cost', 'money'];
        }
        $cols['retail_value'] = ['Value at sale price', 'money'];
        $totals = ['sku' => 'Total', 'product' => count($rows) . ' products', 'category' => '', 'qty' => array_sum(array_column($rows, 'qty')), 'reorder' => '', 'status' => '']
            + ($showCost ? ['cost_value' => array_sum(array_column($rows, 'cost_value'))] : [])
            + ['retail_value' => array_sum(array_column($rows, 'retail_value'))];
        return ['columns' => $cols, 'rows' => $rows, 'totals' => $totals, 'note' => 'As of now (date range not applied). Services are not listed.'];
    }

    private static function movements(array $f): array
    {
        $p = [];
        $w = self::scope($f, 'm.created_at', 'm.branch_id', $p);
        $rows = DB::fetchAll(
            "SELECT m.created_at AS date, b.name AS branch, pr.sku, pr.name AS product, m.type, m.quantity AS qty, m.balance_after AS balance,
                    m.reason, u.full_name AS user
             FROM stock_movements m JOIN products pr ON pr.id = m.product_id JOIN branches b ON b.id = m.branch_id
             LEFT JOIN users u ON u.id = m.created_by
             WHERE $w ORDER BY m.id DESC LIMIT 5000",
            $p
        );
        foreach ($rows as &$r) {
            $r['type'] = Stock::TYPES[$r['type']] ?? $r['type'];
        }
        unset($r);
        return [
            'columns' => ['date' => ['Date', 'date'], 'branch' => ['Branch', 'text'], 'sku' => ['SKU', 'text'], 'product' => ['Product', 'text'], 'type' => ['Type', 'text'],
                          'qty' => ['Change', 'int'], 'balance' => ['Balance after', 'int'], 'reason' => ['Reason', 'text'], 'user' => ['User', 'text']],
            'rows'    => $rows,
            'totals'  => null,
            'note'    => 'Newest first, max 5000 rows.',
        ];
    }

    private static function exams(array $f): array
    {
        $p = [];
        $w = "e.exam_date >= ? AND e.exam_date <= ?";
        array_push($p, $f['from'], $f['to']);
        if ($f['branch']) {
            $w .= ' AND e.branch_id = ?';
            $p[] = $f['branch'];
        }
        $rows = DB::fetchAll(
            "SELECT COALESCE(d.full_name, '(not recorded)') AS doctor, COUNT(*) AS exams,
                    SUM(e.fee_status = 'charged') AS charged, SUM(e.fee_status = 'waived') AS waived,
                    SUM(CASE WHEN e.fee_status = 'charged' AND s.id IS NOT NULL AND s.status <> 'void' THEN e.fee_amount ELSE 0 END) AS billed,
                    SUM(CASE WHEN e.fee_status = 'charged' AND (s.id IS NULL OR s.status = 'void') THEN e.fee_amount ELSE 0 END) AS unbilled,
                    SUM(CASE WHEN e.fee_status = 'waived' THEN e.fee_amount ELSE 0 END) AS waived_value
             FROM exams e LEFT JOIN users d ON d.id = e.doctor_id LEFT JOIN sales s ON s.id = e.fee_sale_id
             WHERE $w GROUP BY d.id, d.full_name ORDER BY exams DESC",
            $p
        );
        return [
            'columns' => ['doctor' => ['Doctor', 'text'], 'exams' => ['Exams', 'int'], 'charged' => ['Fee charged', 'int'], 'waived' => ['Fee waived', 'int'],
                          'billed' => ['Fees billed in POS', 'money'], 'unbilled' => ['Charged, not yet billed', 'money'], 'waived_value' => ['Value waived', 'money']],
            'rows'    => $rows,
            'totals'  => ['doctor' => 'Total'] + self::sum($rows, ['exams', 'charged', 'waived', 'billed', 'unbilled', 'waived_value']),
            'note'    => 'By exam date. "Value waived" uses the exam fee that applied on the day of the exam.',
        ];
    }

    private static function profit(array $f): array
    {
        $p = [];
        $w = self::scope($f, 's.created_at', 's.branch_id', $p);
        $byCat = ($f['by'] ?? 'product') === 'category';
        $key = $byCat ? "COALESCE(c.name, 'Services (exam fees)')" : "COALESCE(CONCAT(pr.sku, ' · ', pr.name), 'Eye exam fees')";
        $rows = DB::fetchAll(
            "SELECT $key AS item, SUM(si.quantity) AS qty, SUM(si.line_total) AS revenue, SUM(si.unit_cost * si.quantity) AS cost
             FROM sale_items si JOIN sales s ON s.id = si.sale_id
             LEFT JOIN products pr ON pr.id = si.product_id LEFT JOIN categories c ON c.id = pr.category_id
             WHERE $w AND s.status <> 'void' GROUP BY item ORDER BY (SUM(si.line_total) - SUM(si.unit_cost * si.quantity)) DESC",
            $p
        );
        foreach ($rows as &$r) {
            $r['profit'] = $r['revenue'] - $r['cost'];
            $r['margin'] = $r['revenue'] > 0 ? $r['profit'] / $r['revenue'] * 100 : 0;
        }
        unset($r);
        $p2 = [];
        $w2 = self::scope($f, 's.created_at', 's.branch_id', $p2);
        $invDisc = (float) DB::value("SELECT COALESCE(SUM(s.discount), 0) FROM sales s WHERE $w2 AND s.status <> 'void'", $p2);
        $t = self::sum($rows, ['qty', 'revenue', 'cost', 'profit']);
        $netProfit = $t['profit'] - $invDisc;
        return [
            'columns' => ['item' => [$byCat ? 'Category' : 'Product', 'text'], 'qty' => ['Qty', 'int'], 'revenue' => ['Revenue', 'money'],
                          'cost' => ['Cost', 'money'], 'profit' => ['Gross profit', 'money'], 'margin' => ['Margin', 'pct']],
            'rows'    => $rows,
            'totals'  => ['item' => 'Total (before invoice discounts)'] + $t + ['margin' => $t['revenue'] > 0 ? $t['profit'] / $t['revenue'] * 100 : 0],
            'summary' => [
                'Revenue'           => $t['revenue'],
                'Invoice discounts' => -$invDisc,
                'Cost of goods'     => -$t['cost'],
                'Net profit'        => $netProfit,
            ],
            'note'    => 'Cost = cost price recorded at the moment of each sale. Invoice-level discounts are subtracted in the summary.',
        ];
    }
    private static function payables(array $f): array
    {
        $p = [];
        $b = $f['branch'] ? ' AND pu.branch_id = ?' : '';
        if ($f['branch']) { $p[] = $f['branch']; }
        $rows = DB::fetchAll(
            "SELECT s.name AS supplier, s.phone, COUNT(*) AS invoices, SUM(pu.balance) AS owed,
                    SUM(CASE WHEN pu.due_date < CURDATE() THEN pu.balance ELSE 0 END) AS overdue,
                    MIN(pu.invoice_date) AS oldest, MIN(pu.due_date) AS next_due
             FROM purchases pu JOIN suppliers s ON s.id = pu.supplier_id
             WHERE pu.status IN ('unpaid','partial') AND pu.balance > 0$b
             GROUP BY s.id, s.name, s.phone ORDER BY owed DESC",
            $p
        );
        return [
            'columns' => ['supplier' => ['Supplier', 'text'], 'phone' => ['Phone', 'text'], 'invoices' => ['Open invoices', 'int'],
                          'owed' => ['We owe', 'money'], 'overdue' => ['Overdue', 'money'], 'oldest' => ['Oldest invoice', 'date'], 'next_due' => ['Earliest due date', 'date']],
            'rows'    => $rows,
            'totals'  => ['supplier' => 'Total', 'phone' => ''] + self::sum($rows, ['invoices', 'owed', 'overdue']),
            'note'    => 'As of now (date range not applied).',
        ];
    }

    private static function purchasesBySupplier(array $f): array
    {
        $p = [$f['from'], $f['to']];
        $b = '';
        if ($f['branch']) { $b = ' AND pu.branch_id = ?'; $p[] = $f['branch']; }
        $bought = DB::fetchAll(
            "SELECT pu.supplier_id, COUNT(*) AS invoices, SUM(pu.total) AS bought FROM purchases pu
             WHERE pu.status <> 'void' AND pu.type = 'purchase' AND pu.invoice_date BETWEEN ? AND ?$b GROUP BY pu.supplier_id", $p);
        $p2 = [$f['from'] . ' 00:00:00', $f['to'] . ' 23:59:59'];
        $b2 = '';
        if ($f['branch']) { $b2 = ' AND sp.branch_id = ?'; $p2[] = $f['branch']; }
        $paid = DB::fetchAll(
            "SELECT sp.supplier_id, SUM(sp.amount) AS paid FROM supplier_payments sp
             WHERE sp.status = 'active' AND sp.created_at BETWEEN ? AND ?$b2 GROUP BY sp.supplier_id", $p2);
        $names = array_column(DB::fetchAll('SELECT id, name FROM suppliers'), 'name', 'id');
        $by = [];
        foreach ($bought as $r) { $by[$r['supplier_id']] = ['invoices' => (int) $r['invoices'], 'bought' => (float) $r['bought'], 'paid' => 0.0]; }
        foreach ($paid as $r) { $by[$r['supplier_id']] = ($by[$r['supplier_id']] ?? ['invoices' => 0, 'bought' => 0.0]); $by[$r['supplier_id']]['paid'] = (float) $r['paid']; }
        $rows = [];
        foreach ($by as $sid => $v) { $rows[] = ['supplier' => $names[$sid] ?? '?'] + $v; }
        usort($rows, fn ($a, $b) => $b['bought'] <=> $a['bought']);
        return [
            'columns' => ['supplier' => ['Supplier', 'text'], 'invoices' => ['Invoices', 'int'], 'bought' => ['Goods bought', 'money'], 'paid' => ['Paid to supplier', 'money']],
            'rows'    => $rows,
            'totals'  => ['supplier' => 'Total'] + self::sum($rows, ['invoices', 'bought', 'paid']),
            'note'    => 'Goods by invoice date; payments by payment date (they may settle older invoices). Old debts and void items excluded.',
        ];
    }
}
