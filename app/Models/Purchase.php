<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Paginator;

final class Purchase
{
    public const STATUSES = ['unpaid' => 'Unpaid', 'partial' => 'Partly paid', 'paid' => 'Paid', 'void' => 'Void'];
    public const BADGES = ['unpaid' => 'badge-red', 'partial' => 'badge-yellow', 'paid' => 'badge-green', 'void' => 'badge-gray'];

    private const SELECT = "SELECT p.*, s.name AS supplier_name, s.phone AS supplier_phone, b.name AS branch_name, b.code AS branch_code,
                                   u.full_name AS created_by_name, v.full_name AS voided_by_name,
                                   (p.due_date IS NOT NULL AND p.due_date < CURDATE() AND p.status IN ('unpaid','partial')) AS overdue
                            FROM purchases p JOIN suppliers s ON s.id = p.supplier_id JOIN branches b ON b.id = p.branch_id
                            LEFT JOIN users u ON u.id = p.created_by LEFT JOIN users v ON v.id = p.voided_by";

    public static function find(int $id): ?array
    {
        return DB::fetch(self::SELECT . ' WHERE p.id = ?', [$id]);
    }

    public static function items(int $id): array
    {
        return DB::fetchAll('SELECT * FROM purchase_items WHERE purchase_id = ? ORDER BY id', [$id]);
    }

    /** Payments that settled (part of) this invoice. */
    public static function payments(int $id): array
    {
        return DB::fetchAll(
            'SELECT a.amount AS allocated, sp.*, m.name AS method_name, u.full_name AS paid_by_name
             FROM supplier_payment_allocations a JOIN supplier_payments sp ON sp.id = a.supplier_payment_id
             JOIN payment_methods m ON m.id = sp.payment_method_id LEFT JOIN users u ON u.id = sp.paid_by
             WHERE a.purchase_id = ? ORDER BY sp.id',
            [$id]
        );
    }

    public static function forSupplier(int $supplierId): array
    {
        return DB::fetchAll(self::SELECT . ' WHERE p.supplier_id = ? ORDER BY p.invoice_date DESC, p.id DESC', [$supplierId]);
    }

    /** @return array{0: array, 1: Paginator, 2: array} */
    public static function list(array $f, int $perPage = 30): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['supplier'])) { $w[] = 'p.supplier_id = ?'; $p[] = (int) $f['supplier']; }
        if (!empty($f['branch'])) { $w[] = 'p.branch_id = ?'; $p[] = (int) $f['branch']; }
        if (($f['status'] ?? '') === 'open') {
            $w[] = "p.status IN ('unpaid','partial')";
        } elseif (($f['status'] ?? '') === 'overdue') {
            $w[] = "p.status IN ('unpaid','partial') AND p.due_date < CURDATE()";
        } elseif (!empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $w[] = 'p.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['from'])) { $w[] = 'p.invoice_date >= ?'; $p[] = $f['from']; }
        if (!empty($f['to'])) { $w[] = 'p.invoice_date <= ?'; $p[] = $f['to']; }
        if (!empty($f['q'])) {
            $w[] = '(p.purchase_no LIKE ? OR p.supplier_invoice_no LIKE ? OR s.name LIKE ?)';
            array_push($p, '%' . $f['q'] . '%', '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        $where = implode(' AND ', $w);
        $tot = DB::fetch(
            "SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN p.status <> 'void' THEN p.total END), 0) total,
                    COALESCE(SUM(CASE WHEN p.status <> 'void' THEN p.paid END), 0) paid,
                    COALESCE(SUM(CASE WHEN p.status <> 'void' THEN p.balance END), 0) balance
             FROM purchases p JOIN suppliers s ON s.id = p.supplier_id WHERE $where",
            $p
        );
        $pager = new Paginator((int) $tot['n'], $perPage);
        $rows = DB::fetchAll(self::SELECT . " WHERE $where ORDER BY p.invoice_date DESC, p.id DESC LIMIT {$pager->limit} OFFSET {$pager->offset}", $p);
        return [$rows, $pager, $tot];
    }
}
