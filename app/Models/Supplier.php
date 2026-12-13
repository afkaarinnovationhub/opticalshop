<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Supplier
{
    /** Totals per supplier (void invoices / payments excluded). */
    private const TOTALS = "(SELECT COALESCE(SUM(p.total), 0) FROM purchases p WHERE p.supplier_id = s.id AND p.status <> 'void') AS purchased,
                            (SELECT COALESCE(SUM(p.balance), 0) FROM purchases p WHERE p.supplier_id = s.id AND p.status IN ('unpaid','partial')) AS owed,
                            (SELECT COALESCE(SUM(p.balance), 0) FROM purchases p WHERE p.supplier_id = s.id AND p.status IN ('unpaid','partial')
                                AND p.due_date IS NOT NULL AND p.due_date < CURDATE()) AS overdue,
                            (SELECT MAX(p.invoice_date) FROM purchases p WHERE p.supplier_id = s.id AND p.status <> 'void') AS last_purchase,
                            (SELECT COUNT(*) FROM purchases p WHERE p.supplier_id = s.id AND p.status <> 'void') AS invoices,
                            (SELECT COALESCE(SUM(sp.amount), 0) FROM supplier_payments sp WHERE sp.supplier_id = s.id AND sp.status = 'active') AS paid";

    public static function find(int $id): ?array
    {
        return DB::fetch('SELECT s.*, ' . self::TOTALS . ' FROM suppliers s WHERE s.id = ?', [$id]);
    }

    public static function list(string $q = '', string $filter = ''): array
    {
        $w = ['1=1'];
        $p = [];
        if ($q !== '') {
            $w[] = '(s.name LIKE ? OR s.phone LIKE ? OR s.contact_person LIKE ?)';
            array_push($p, "%$q%", '%' . (normalize_phone($q) ?? $q) . '%', "%$q%");
        }
        if ($filter === 'inactive') {
            $w[] = 's.active = 0';
        } elseif ($filter !== 'all') {
            $w[] = 's.active = 1';
        }
        $rows = DB::fetchAll('SELECT s.*, ' . self::TOTALS . ' FROM suppliers s WHERE ' . implode(' AND ', $w) . ' ORDER BY s.name', $p);
        if ($filter === 'owing') {
            $rows = array_values(array_filter($rows, fn ($r) => (float) $r['owed'] > 0));
        }
        return $rows;
    }

    /** id => name for dropdowns (active only). */
    public static function options(): array
    {
        return array_column(DB::fetchAll('SELECT id, name FROM suppliers WHERE active = 1 ORDER BY name'), 'name', 'id');
    }

    public static function totalOwed(): float
    {
        return (float) DB::value("SELECT COALESCE(SUM(balance), 0) FROM purchases WHERE status IN ('unpaid','partial')");
    }

    public static function create(array $d): int
    {
        return DB::insert('suppliers', $d);
    }

    public static function update(int $id, array $d): void
    {
        DB::update('suppliers', $id, $d);
    }

    public static function nameExists(string $name, ?int $except = null): bool
    {
        return (bool) DB::value('SELECT 1 FROM suppliers WHERE LOWER(name) = LOWER(?) AND id <> ?', [$name, $except ?? 0]);
    }

    /**
     * Account statement: every invoice (debt +) and payment (debt −) in date order,
     * with the running balance after each line. Void documents are left out.
     */
    public static function statement(int $supplierId): array
    {
        $rows = DB::fetchAll(
            "SELECT * FROM (
                SELECT 'invoice' AS kind, p.id, p.purchase_no AS number, p.type AS sub, p.supplier_invoice_no AS ref,
                       p.invoice_date AS day, p.created_at AS at, p.total AS amount, p.balance AS open_balance, p.status
                  FROM purchases p WHERE p.supplier_id = ? AND p.status <> 'void'
                UNION ALL
                SELECT 'payment', sp.id, sp.voucher_no, m.name, sp.reference,
                       DATE(sp.created_at), sp.created_at, sp.amount, 0, sp.status
                  FROM supplier_payments sp JOIN payment_methods m ON m.id = sp.payment_method_id
                 WHERE sp.supplier_id = ? AND sp.status = 'active'
             ) t ORDER BY day, at, kind, id",
            [$supplierId, $supplierId]
        );
        $bal = 0;
        foreach ($rows as &$r) {
            $c = (int) round((float) $r['amount'] * 100);
            $bal += $r['kind'] === 'invoice' ? $c : -$c;
            $r['running'] = $bal / 100;
        }
        unset($r);
        return array_reverse($rows); // newest first
    }

    public static function payments(int $supplierId): array
    {
        return DB::fetchAll(
            "SELECT sp.*, m.name AS method_name, u.full_name AS paid_by_name, b.name AS branch_name,
                    (SELECT GROUP_CONCAT(pu.purchase_no ORDER BY pu.id SEPARATOR ', ') FROM supplier_payment_allocations a
                       JOIN purchases pu ON pu.id = a.purchase_id WHERE a.supplier_payment_id = sp.id) AS invoices
             FROM supplier_payments sp JOIN payment_methods m ON m.id = sp.payment_method_id
             JOIN branches b ON b.id = sp.branch_id LEFT JOIN users u ON u.id = sp.paid_by
             WHERE sp.supplier_id = ? ORDER BY sp.id DESC",
            [$supplierId]
        );
    }
}
