<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Paginator;

/**
 * Customers / patients. Shared across all branches (a patient can visit any
 * branch); branch_id records where they were registered. Soft-deleted rows
 * (deleted_at set) are hidden everywhere.
 */
final class Customer
{
    public const GENDERS = ['male' => 'Male', 'female' => 'Female'];

    public static function find(int $id): ?array
    {
        return DB::fetch(
            'SELECT c.*, b.name AS branch_name, u.full_name AS created_by_name
             FROM customers c
             JOIN branches b ON b.id = c.branch_id
             LEFT JOIN users u ON u.id = c.created_by
             WHERE c.id = ? AND c.deleted_at IS NULL',
            [$id]
        );
    }

    /** Build WHERE for a quick search by phone, name or customer code. */
    private static function searchWhere(?string $q, array &$params): string
    {
        $where = 'c.deleted_at IS NULL';
        $q = trim((string) $q);
        if ($q === '') {
            return $where;
        }
        $phone = normalize_phone($q);
        $parts = ['c.full_name LIKE ?'];
        $params[] = '%' . $q . '%';
        if ($phone !== null && preg_match('/^\+?\d{3,}$/', $phone)) {
            $parts[] = 'c.phone LIKE ?';
            $parts[] = 'c.phone2 LIKE ?';
            $params[] = '%' . ltrim($phone, '+') . '%';
            $params[] = '%' . ltrim($phone, '+') . '%';
        }
        if (preg_match('/^c-?0*(\d+)$/i', $q, $m)) {
            $parts[] = 'c.id = ?';
            $params[] = (int) $m[1];
        }
        return $where . ' AND (' . implode(' OR ', $parts) . ')';
    }

    /** @return array{0: array, 1: Paginator} */
    public static function search(?string $q, int $perPage = 25): array
    {
        $params = [];
        $where = self::searchWhere($q, $params);
        $total = (int) DB::value("SELECT COUNT(*) FROM customers c WHERE $where", $params);
        $pager = new Paginator($total, $perPage);
        $rows = DB::fetchAll(
            "SELECT c.*, b.name AS branch_name,
                    (SELECT MAX(e.exam_date) FROM exams e WHERE e.customer_id = c.id) AS last_exam
             FROM customers c JOIN branches b ON b.id = c.branch_id
             WHERE $where
             ORDER BY c.id DESC
             LIMIT {$pager->limit} OFFSET {$pager->offset}",
            $params
        );
        return [$rows, $pager];
    }

    /** Other customers already using this phone (to warn about duplicates). */
    public static function findByPhone(string $phone, ?int $exceptId = null): array
    {
        return DB::fetchAll(
            'SELECT id, customer_code, full_name, phone FROM customers
             WHERE deleted_at IS NULL AND (phone = ? OR phone2 = ?) AND id <> ? ORDER BY id LIMIT 10',
            [$phone, $phone, $exceptId ?? 0]
        );
    }

    public static function create(array $data): int
    {
        return DB::transaction(function () use ($data) {
            $id = DB::insert('customers', $data);
            DB::update('customers', $id, ['customer_code' => self::code($id)]);
            return $id;
        });
    }

    public static function code(int $id): string
    {
        return sprintf('C-%06d', $id);
    }

    public static function update(int $id, array $data): void
    {
        DB::update('customers', $id, $data);
    }

    public static function softDelete(int $id): void
    {
        DB::query('UPDATE customers SET deleted_at = NOW() WHERE id = ?', [$id]);
    }

    public static function countRegisteredToday(?int $branchId): int
    {
        return (int) DB::value(
            'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND DATE(created_at) = CURDATE()'
            . ($branchId ? ' AND branch_id = ?' : ''),
            $branchId ? [$branchId] : []
        );
    }

    // --- Profile data (sales & job orders come alive in Phases 3 & 4) ---------

    public static function sales(int $id): array
    {
        return DB::fetchAll(
            'SELECT s.*, b.name AS branch_name FROM sales s JOIN branches b ON b.id = s.branch_id
             WHERE s.customer_id = ? ORDER BY s.id DESC LIMIT 50',
            [$id]
        );
    }

    public static function jobOrders(int $id): array
    {
        return DB::fetchAll(
            'SELECT j.*, b.name AS branch_name FROM job_orders j JOIN branches b ON b.id = j.branch_id
             WHERE j.customer_id = ? ORDER BY j.id DESC LIMIT 50',
            [$id]
        );
    }

    public static function outstandingBalance(int $id): float
    {
        return (float) DB::value(
            "SELECT COALESCE(SUM(balance), 0) FROM sales WHERE customer_id = ? AND status IN ('partial','unpaid')",
            [$id]
        );
    }
}
