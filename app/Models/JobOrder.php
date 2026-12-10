<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Paginator;

final class JobOrder
{
    private const SELECT = "SELECT j.*, c.full_name AS customer_name, c.phone AS customer_phone, c.customer_code,
                                   s.invoice_no, s.total AS sale_total, s.paid AS sale_paid, s.balance AS sale_balance, s.status AS sale_status,
                                   b.name AS branch_name, u.full_name AS created_by_name, d.full_name AS delivered_by_name,
                                   (j.promised_date IS NOT NULL AND j.promised_date < CURDATE() AND j.status IN ('pending','in_workshop')) AS overdue
                            FROM job_orders j
                            JOIN sales s ON s.id = j.sale_id
                            JOIN branches b ON b.id = j.branch_id
                            LEFT JOIN customers c ON c.id = j.customer_id
                            LEFT JOIN users u ON u.id = j.created_by
                            LEFT JOIN users d ON d.id = j.delivered_by";

    public static function find(int $id): ?array
    {
        return DB::fetch(self::SELECT . ' WHERE j.id = ?', [$id]);
    }

    public static function items(int $jobId): array
    {
        return DB::fetchAll(
            "SELECT ji.item_role, si.item_name, si.sku, si.quantity, p.brand, p.model, p.color, p.size, p.attributes
             FROM job_order_items ji JOIN sale_items si ON si.id = ji.sale_item_id LEFT JOIN products p ON p.id = si.product_id
             WHERE ji.job_order_id = ? ORDER BY FIELD(ji.item_role, 'frame', 'lens', 'other'), ji.id",
            [$jobId]
        );
    }

    public static function logs(int $jobId): array
    {
        return DB::fetchAll(
            'SELECT l.*, u.full_name AS user_name FROM job_order_status_logs l LEFT JOIN users u ON u.id = l.created_by
             WHERE l.job_order_id = ? ORDER BY l.id',
            [$jobId]
        );
    }

    public static function forSale(int $saleId): array
    {
        return DB::fetchAll(self::SELECT . ' WHERE j.sale_id = ? ORDER BY j.id', [$saleId]);
    }

    /** Open jobs for the board, grouped by status. Filters: q, overdue. */
    public static function board(?int $branchId, array $f): array
    {
        [$w, $p] = self::where($branchId, $f);
        $rows = DB::fetchAll(self::SELECT . " WHERE $w AND j.status IN ('pending','in_workshop','ready')
                             ORDER BY (j.promised_date IS NULL), j.promised_date, j.id", $p);
        $cols = ['pending' => [], 'in_workshop' => [], 'ready' => []];
        foreach ($rows as $r) {
            $cols[$r['status']][] = $r;
        }
        return $cols;
    }

    /** Table list for delivered / cancelled / all. @return array{0: array, 1: Paginator} */
    public static function list(?int $branchId, array $f, int $perPage = 30): array
    {
        [$w, $p] = self::where($branchId, $f);
        if (!empty($f['status']) && $f['status'] !== 'all') {
            $w .= ' AND j.status = ?';
            $p[] = $f['status'];
        }
        $total = (int) DB::value("SELECT COUNT(*) FROM job_orders j LEFT JOIN customers c ON c.id = j.customer_id JOIN sales s ON s.id = j.sale_id WHERE $w", $p);
        $pager = new Paginator($total, $perPage);
        $rows = DB::fetchAll(self::SELECT . " WHERE $w ORDER BY j.id DESC LIMIT {$pager->limit} OFFSET {$pager->offset}", $p);
        return [$rows, $pager];
    }

    private static function where(?int $branchId, array $f): array
    {
        $w = ['1=1'];
        $p = [];
        if ($branchId) {
            $w[] = 'j.branch_id = ?';
            $p[] = $branchId;
        }
        if (!empty($f['q'])) {
            $w[] = '(j.job_no LIKE ? OR s.invoice_no LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like, '%' . (normalize_phone($f['q']) ?? $f['q']) . '%');
        }
        if (!empty($f['overdue'])) {
            $w[] = "j.promised_date < CURDATE() AND j.status IN ('pending','in_workshop')";
        }
        return [implode(' AND ', $w), $p];
    }

    /** Counts per status for open jobs + overdue (dashboard / tabs). */
    public static function counts(?int $branchId): array
    {
        $b = $branchId ? ' AND branch_id = ?' : '';
        $p = $branchId ? [$branchId] : [];
        $rows = DB::fetchAll("SELECT status, COUNT(*) AS n FROM job_orders WHERE 1=1$b GROUP BY status", $p);
        $out = array_fill_keys(['pending', 'in_workshop', 'ready', 'delivered', 'cancelled'], 0);
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['n'];
        }
        $out['overdue'] = (int) DB::value(
            "SELECT COUNT(*) FROM job_orders WHERE promised_date < CURDATE() AND status IN ('pending','in_workshop')$b",
            $p
        );
        $out['open'] = $out['pending'] + $out['in_workshop'] + $out['ready'];
        return $out;
    }
}
