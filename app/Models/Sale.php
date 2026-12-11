<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Paginator;

final class Sale
{
    public const STATUSES = ['paid' => 'Paid', 'partial' => 'Partial', 'unpaid' => 'Unpaid', 'void' => 'Void'];
    public const BADGES = ['paid' => 'badge-green', 'partial' => 'badge-yellow', 'unpaid' => 'badge-red', 'void' => 'badge-gray'];

    private const SELECT = 'SELECT s.*, c.full_name AS customer_name, c.phone AS customer_phone, c.customer_code,
                                   b.name AS branch_name, b.code AS branch_code, u.full_name AS cashier_name, v.full_name AS voided_by_name
                            FROM sales s
                            JOIN branches b ON b.id = s.branch_id
                            LEFT JOIN customers c ON c.id = s.customer_id
                            LEFT JOIN users u ON u.id = s.created_by
                            LEFT JOIN users v ON v.id = s.voided_by';

    public static function find(int $id): ?array
    {
        return DB::fetch(self::SELECT . ' WHERE s.id = ?', [$id]);
    }

    public static function items(int $saleId): array
    {
        return DB::fetchAll('SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id', [$saleId]);
    }

    public static function payments(int $saleId): array
    {
        return DB::fetchAll(
            'SELECT p.*, m.name AS method_name, u.full_name AS received_by_name, b.name AS branch_name
             FROM payments p JOIN payment_methods m ON m.id = p.payment_method_id
             JOIN branches b ON b.id = p.branch_id LEFT JOIN users u ON u.id = p.received_by
             WHERE p.sale_id = ? ORDER BY p.id',
            [$saleId]
        );
    }

    /**
     * Sales list. Filters: q (invoice / customer name / phone), status, from, to.
     * @return array{0: array, 1: Paginator, 2: array totals}
     */
    public static function list(?int $branchId, array $f, int $perPage = 30): array
    {
        $where = ['1=1'];
        $p = [];
        if ($branchId) { $where[] = 's.branch_id = ?'; $p[] = $branchId; }
        if (!empty($f['status']) && isset(self::STATUSES[$f['status']])) { $where[] = 's.status = ?'; $p[] = $f['status']; }
        if (!empty($f['from'])) { $where[] = 's.created_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
        if (!empty($f['to'])) { $where[] = 's.created_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
        if (!empty($f['q'])) {
            $where[] = '(s.invoice_no LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
            array_push($p, '%' . $f['q'] . '%', '%' . $f['q'] . '%', '%' . (normalize_phone($f['q']) ?? $f['q']) . '%');
        }
        $w = implode(' AND ', $where);
        $from = 'FROM sales s LEFT JOIN customers c ON c.id = s.customer_id';
        $totals = DB::fetch(
            "SELECT COUNT(*) AS n,
                    COALESCE(SUM(CASE WHEN s.status <> 'void' THEN s.total END), 0) AS total,
                    COALESCE(SUM(CASE WHEN s.status <> 'void' THEN s.paid END), 0) AS paid,
                    COALESCE(SUM(CASE WHEN s.status <> 'void' THEN s.balance END), 0) AS balance
             $from WHERE $w",
            $p
        );
        $pager = new Paginator((int) $totals['n'], $perPage);
        $rows = DB::fetchAll(self::SELECT . " WHERE $w ORDER BY s.id DESC LIMIT {$pager->limit} OFFSET {$pager->offset}", $p);
        return [$rows, $pager, $totals];
    }

    /**
     * Open invoices (balance > 0) matching an invoice number or customer phone/name.
     * Each branch collects only its own debts, so results are limited to $branchId
     * (null = admin viewing all branches, read-only).
     */
    public static function outstanding(string $q, ?int $branchId): array
    {
        $phone = normalize_phone($q) ?? $q;
        $params = ['%' . $q . '%', '%' . $phone . '%', '%' . $phone . '%', '%' . $q . '%', strtoupper($q)];
        if ($branchId) {
            $params[] = $branchId;
        }
        return DB::fetchAll(
            self::SELECT . " WHERE s.status IN ('partial','unpaid') AND s.balance > 0
               AND (s.invoice_no LIKE ? OR c.phone LIKE ? OR c.phone2 LIKE ? OR c.full_name LIKE ? OR c.customer_code = ?)"
            . ($branchId ? ' AND s.branch_id = ?' : '') . '
             ORDER BY s.id DESC LIMIT 50',
            $params
        );
    }

    /**
     * Everyone who still owes money: open invoices (balance > 0), oldest first,
     * optionally filtered by invoice no / customer name / phone / code.
     * Returns [rows, summary] where summary = invoices, customers, balance.
     */
    public static function openInvoices(?int $branchId, string $q = ''): array
    {
        $where = ["s.status IN ('partial','unpaid')", 's.balance > 0'];
        $p = [];
        if ($branchId) {
            $where[] = 's.branch_id = ?';
            $p[] = $branchId;
        }
        $q = trim($q);
        if ($q !== '') {
            $phone = normalize_phone($q) ?? $q;
            $where[] = '(s.invoice_no LIKE ? OR c.phone LIKE ? OR c.phone2 LIKE ? OR c.full_name LIKE ? OR c.customer_code = ?)';
            array_push($p, '%' . $q . '%', '%' . $phone . '%', '%' . $phone . '%', '%' . $q . '%', strtoupper($q));
        }
        $w = implode(' AND ', $where);
        $summary = DB::fetch(
            "SELECT COUNT(*) AS invoices, COUNT(DISTINCT s.customer_id) AS customers, COALESCE(SUM(s.balance), 0) AS balance
             FROM sales s LEFT JOIN customers c ON c.id = s.customer_id WHERE $w",
            $p
        );
        $rows = DB::fetchAll(
            str_replace('FROM sales s', ', DATEDIFF(CURDATE(), DATE(s.created_at)) AS days_open FROM sales s', self::SELECT)
            . " WHERE $w ORDER BY s.created_at, s.id LIMIT 300",
            $p
        );
        return [$rows, $summary];
    }

    /** Open balances this customer has at OTHER branches (shown as information only). */
    public static function otherBranchBalance(string $q, int $branchId): float
    {
        $phone = normalize_phone($q) ?? $q;
        return (float) DB::value(
            "SELECT COALESCE(SUM(s.balance), 0) FROM sales s LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.status IN ('partial','unpaid') AND s.branch_id <> ?
               AND (s.invoice_no LIKE ? OR c.phone LIKE ? OR c.full_name LIKE ? OR c.customer_code = ?)",
            [$branchId, '%' . $q . '%', '%' . $phone . '%', '%' . $q . '%', strtoupper($q)]
        );
    }

    /** Today's figures for the dashboard (void sales excluded). */
    public static function todayStats(?int $branchId): array
    {
        $b = $branchId ? ' AND branch_id = ?' : '';
        $p = $branchId ? [$branchId] : [];
        $sales = DB::fetch(
            "SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS total FROM sales WHERE status <> 'void' AND DATE(created_at) = CURDATE()$b",
            $p
        );
        $paid = (float) DB::value(
            "SELECT COALESCE(SUM(p.amount), 0) FROM payments p JOIN sales s ON s.id = p.sale_id
             WHERE s.status <> 'void' AND DATE(p.created_at) = CURDATE()" . ($branchId ? ' AND p.branch_id = ?' : ''),
            $p
        );
        return ['count' => (int) $sales['n'], 'total' => (float) $sales['total'], 'received' => $paid];
    }
}
