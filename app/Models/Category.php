<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

/** Product categories (admin-configurable). */
final class Category
{
    public static function all(bool $activeOnly = false): array
    {
        return DB::fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS product_count
             FROM categories c' . ($activeOnly ? ' WHERE c.active = 1' : '') . ' ORDER BY c.sort_order, c.name'
        );
    }

    public static function find(int $id): ?array
    {
        return DB::fetch('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    /** Case-insensitive lookup by name (used by CSV import). */
    public static function findByName(string $name): ?array
    {
        return DB::fetch('SELECT * FROM categories WHERE LOWER(name) = LOWER(?)', [trim($name)]);
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (bool) DB::value('SELECT 1 FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ?', [$name, $exceptId ?? 0]);
    }

    public static function prefixExists(string $prefix, ?int $exceptId = null): bool
    {
        return (bool) DB::value('SELECT 1 FROM categories WHERE sku_prefix = ? AND id <> ?', [$prefix, $exceptId ?? 0]);
    }

    public static function create(array $data): int
    {
        $data['sort_order'] = (int) DB::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories');
        return DB::insert('categories', $data);
    }

    public static function update(int $id, array $data): void
    {
        DB::update('categories', $id, $data);
    }
}
