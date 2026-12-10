<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Paginator;

/**
 * Products: any sellable item (frames, lenses, watches, services ...).
 * SKU is generated from the category prefix + id, e.g. FRM-000012.
 */
final class Product
{
    public const LENS_TYPES = ['single_vision' => 'Single vision', 'bifocal' => 'Bifocal', 'progressive' => 'Progressive'];
    public const COATINGS = ['anti_glare' => 'Anti-glare', 'blue_cut' => 'Blue cut', 'photochromic' => 'Photochromic'];

    public static function find(int $id): ?array
    {
        $p = DB::fetch(
            'SELECT p.*, c.name AS category_name, c.is_lens FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id]
        );
        if ($p) {
            $p['attrs'] = $p['attributes'] ? (json_decode($p['attributes'], true) ?: []) : [];
        }
        return $p;
    }

    /**
     * List with stock for a branch (null = total across branches).
     * Filters: q (name/sku/brand/model/barcode), category, status (active|inactive|all), stock (low|out).
     * @return array{0: array, 1: Paginator}
     */
    public static function list(?int $branchId, array $f, int $perPage = 30): array
    {
        $where = ['p.deleted_at IS NULL'];
        $p = [];
        if (!empty($f['q'])) {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ? OR p.model LIKE ? OR p.barcode = ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like, $like, $f['q']);
        }
        if (!empty($f['category'])) {
            $where[] = 'p.category_id = ?';
            $p[] = (int) $f['category'];
        }
        $status = $f['status'] ?? 'active';
        if ($status === 'active') {
            $where[] = 'p.active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'p.active = 0';
        }
        $qtyExpr = $branchId
            ? '(SELECT COALESCE(SUM(quantity), 0) FROM branch_stock WHERE product_id = p.id AND branch_id = ' . (int) $branchId . ')'
            : '(SELECT COALESCE(SUM(quantity), 0) FROM branch_stock WHERE product_id = p.id)';
        if (($f['stock'] ?? '') === 'out') {
            $where[] = "p.track_stock = 1 AND $qtyExpr <= 0";
        } elseif (($f['stock'] ?? '') === 'low') {
            $where[] = "p.track_stock = 1 AND p.reorder_level > 0 AND $qtyExpr <= p.reorder_level";
        }
        $w = implode(' AND ', $where);
        $total = (int) DB::value("SELECT COUNT(*) FROM products p WHERE $w", $p);
        $pager = new Paginator($total, $perPage);
        $rows = DB::fetchAll(
            "SELECT p.*, c.name AS category_name, $qtyExpr AS quantity
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE $w ORDER BY p.name LIMIT {$pager->limit} OFFSET {$pager->offset}",
            $p
        );
        return [$rows, $pager];
    }

    /** Quick search for pickers (stock-in, POS). */
    public static function search(string $q, ?int $branchId, int $limit = 15): array
    {
        $like = '%' . $q . '%';
        return DB::fetchAll(
            'SELECT p.id, p.sku, p.name, p.brand, p.model, p.color, p.size, p.cost_price, p.sale_price, p.track_stock,
                    c.name AS category_name, c.is_lens, COALESCE(bs.quantity, 0) AS quantity
             FROM products p JOIN categories c ON c.id = p.category_id
             LEFT JOIN branch_stock bs ON bs.product_id = p.id AND bs.branch_id = ?
             WHERE p.deleted_at IS NULL AND p.active = 1
               AND (p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ? OR p.model LIKE ? OR p.barcode = ?)
             ORDER BY (p.sku = ?) DESC, p.name LIMIT ' . (int) $limit,
            [$branchId ?? 0, $like, $like, $like, $like, $q, $q]
        );
    }

    /**
     * Products for the POS grid: active items, optional category and text filter,
     * with stock in the given branch. Items in stock first, then alphabetical.
     */
    public static function forPos(?int $branchId, ?int $categoryId, string $q = '', int $limit = 60): array
    {
        $where = ['p.deleted_at IS NULL', 'p.active = 1', 'c.active = 1'];
        $p = [$branchId ?? 0];
        if ($categoryId) {
            $where[] = 'p.category_id = ?';
            $p[] = $categoryId;
        }
        if ($q !== '') {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ? OR p.model LIKE ? OR p.barcode = ?)';
            $like = '%' . $q . '%';
            array_push($p, $like, $like, $like, $like, $q);
        }
        return DB::fetchAll(
            'SELECT p.id, p.sku, p.name, p.brand, p.model, p.color, p.size, p.cost_price, p.sale_price, p.track_stock, p.attributes,
                    c.name AS category_name, c.is_lens, COALESCE(bs.quantity, 0) AS quantity
             FROM products p JOIN categories c ON c.id = p.category_id
             LEFT JOIN branch_stock bs ON bs.product_id = p.id AND bs.branch_id = ?
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY (p.track_stock = 1 AND COALESCE(bs.quantity, 0) <= 0), c.sort_order, p.name
             LIMIT ' . (int) $limit,
            $p
        );
    }

    public static function create(array $data, string $skuPrefix): int
    {
        return DB::transaction(function () use ($data, $skuPrefix) {
            $data['sku'] = $data['sku'] ?? ('TMP-' . bin2hex(random_bytes(6)));
            $auto = str_starts_with($data['sku'], 'TMP-');
            $id = DB::insert('products', $data);
            if ($auto) {
                DB::update('products', $id, ['sku' => self::makeSku($skuPrefix, $id)]);
            }
            return $id;
        });
    }

    public static function makeSku(string $prefix, int $id): string
    {
        return strtoupper($prefix) . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function update(int $id, array $data): void
    {
        DB::update('products', $id, $data);
    }

    public static function softDelete(int $id): void
    {
        DB::query('UPDATE products SET deleted_at = NOW(), active = 0 WHERE id = ?', [$id]);
    }

    public static function skuExists(string $sku, ?int $exceptId = null): bool
    {
        return (bool) DB::value('SELECT 1 FROM products WHERE sku = ? AND id <> ?', [$sku, $exceptId ?? 0]);
    }

    public static function barcodeExists(string $barcode, ?int $exceptId = null): bool
    {
        return (bool) DB::value('SELECT 1 FROM products WHERE barcode = ? AND id <> ?', [$barcode, $exceptId ?? 0]);
    }

    public static function totalStock(int $id): int
    {
        return (int) DB::value('SELECT COALESCE(SUM(quantity), 0) FROM branch_stock WHERE product_id = ?', [$id]);
    }

    /** Human-readable lens attributes, e.g. "Progressive · 1.67 · Anti-glare, Blue cut". */
    public static function lensSummary(array $attrs): string
    {
        $parts = [];
        if (!empty($attrs['lens_type'])) {
            $parts[] = self::LENS_TYPES[$attrs['lens_type']] ?? $attrs['lens_type'];
        }
        if (!empty($attrs['material'])) {
            $parts[] = $attrs['material'];
        }
        if (!empty($attrs['coatings'])) {
            $parts[] = implode(', ', array_map(fn ($c) => self::COATINGS[$c] ?? $c, $attrs['coatings']));
        }
        if (!empty($attrs['power_range'])) {
            $parts[] = 'Range ' . $attrs['power_range'];
        }
        return implode(' · ', $parts);
    }
}
