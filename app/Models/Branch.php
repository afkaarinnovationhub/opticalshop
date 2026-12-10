<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Branch
{
    public static function find(int $id): ?array
    {
        return DB::fetch('SELECT * FROM branches WHERE id = ?', [$id]);
    }

    public static function all(bool $activeOnly = false): array
    {
        $sql = 'SELECT b.*, (SELECT COUNT(*) FROM users u WHERE u.branch_id = b.id AND u.active = 1) AS user_count
                FROM branches b';
        if ($activeOnly) {
            $sql .= ' WHERE b.active = 1';
        }
        return DB::fetchAll($sql . ' ORDER BY b.id');
    }

    /** id => name, for dropdowns. */
    public static function options(bool $activeOnly = true): array
    {
        $rows = DB::fetchAll('SELECT id, name FROM branches' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY id');
        return array_column($rows, 'name', 'id');
    }

    public static function codeExists(string $code, ?int $exceptId = null): bool
    {
        return (bool) DB::value('SELECT 1 FROM branches WHERE code = ? AND id <> ?', [$code, $exceptId ?? 0]);
    }

    public static function countActive(?int $exceptId = null): int
    {
        return (int) DB::value('SELECT COUNT(*) FROM branches WHERE active = 1 AND id <> ?', [$exceptId ?? 0]);
    }

    public static function create(array $data): int
    {
        return DB::insert('branches', $data);
    }

    public static function update(int $id, array $data): void
    {
        DB::update('branches', $id, $data);
    }

    /** Logo for printing: branch logo, else global shop logo. */
    public static function logoFor(?array $branch): ?string
    {
        return ($branch['logo_path'] ?? null) ?: (Setting::get('shop_logo') ?: null);
    }

    /**
     * Next number in a per-branch yearly sequence (e.g. invoices).
     * MUST be called inside a DB transaction - the row is locked FOR UPDATE.
     */
    public static function nextSequence(int $branchId, string $name, ?int $year = null): int
    {
        $year = $year ?? (int) date('Y');
        DB::query(
            'INSERT IGNORE INTO branch_sequences (branch_id, seq_name, seq_year, last_value) VALUES (?, ?, ?, 0)',
            [$branchId, $name, $year]
        );
        $current = (int) DB::value(
            'SELECT last_value FROM branch_sequences WHERE branch_id = ? AND seq_name = ? AND seq_year = ? FOR UPDATE',
            [$branchId, $name, $year]
        );
        $next = $current + 1;
        DB::query(
            'UPDATE branch_sequences SET last_value = ? WHERE branch_id = ? AND seq_name = ? AND seq_year = ?',
            [$next, $branchId, $name, $year]
        );
        return $next;
    }
}
