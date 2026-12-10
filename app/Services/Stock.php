<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database as DB;

/**
 * The ONLY place that changes stock quantities.
 *
 * Every change updates branch_stock and writes a stock_movements row in the
 * same transaction, so the ledger always explains the current quantity.
 */
final class Stock
{
    public const TYPES = [
        'opening'      => 'Opening stock',
        'stock_in'     => 'Stock in',
        'sale'         => 'Sale',
        'return'       => 'Return',
        'adjustment'   => 'Adjustment',
        'transfer_in'  => 'Transfer in',
        'transfer_out' => 'Transfer out',
    ];

    /**
     * Record a movement. $qty is signed (+ in, - out).
     * Returns the new balance. Throws \RuntimeException when stock would go negative
     * (unless $allowNegative).
     */
    public static function move(
        int $branchId,
        int $productId,
        string $type,
        int $qty,
        ?string $reason = null,
        ?string $refType = null,
        ?int $refId = null,
        ?float $unitCost = null,
        bool $allowNegative = false
    ): int {
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException("Unknown stock movement type $type");
        }
        if ($qty === 0) {
            throw new \RuntimeException('Quantity cannot be zero.');
        }

        return DB::transaction(function () use ($branchId, $productId, $type, $qty, $reason, $refType, $refId, $unitCost, $allowNegative) {
            DB::query('INSERT IGNORE INTO branch_stock (branch_id, product_id, quantity) VALUES (?, ?, 0)', [$branchId, $productId]);
            $current = (int) DB::value(
                'SELECT quantity FROM branch_stock WHERE branch_id = ? AND product_id = ? FOR UPDATE',
                [$branchId, $productId]
            );
            $new = $current + $qty;
            if ($new < 0 && !$allowNegative) {
                $name = (string) DB::value('SELECT name FROM products WHERE id = ?', [$productId]);
                throw new \RuntimeException("Not enough stock for \"$name\": $current available, " . abs($qty) . ' needed.');
            }
            DB::query('UPDATE branch_stock SET quantity = ? WHERE branch_id = ? AND product_id = ?', [$new, $branchId, $productId]);
            DB::insert('stock_movements', [
                'branch_id'      => $branchId,
                'product_id'     => $productId,
                'type'           => $type,
                'quantity'       => $qty,
                'balance_after'  => $new,
                'unit_cost'      => $unitCost,
                'reference_type' => $refType,
                'reference_id'   => $refId,
                'reason'         => $reason !== null ? mb_substr($reason, 0, 255) : null,
                'created_by'     => Auth::id(),
            ]);
            return $new;
        });
    }

    public static function quantity(int $branchId, int $productId): int
    {
        return (int) DB::value('SELECT quantity FROM branch_stock WHERE branch_id = ? AND product_id = ?', [$branchId, $productId]);
    }

    /** Quantity per branch for one product: [branch_id => [name, quantity]]. */
    public static function byBranch(int $productId): array
    {
        return DB::fetchAll(
            'SELECT b.id, b.name, COALESCE(bs.quantity, 0) AS quantity
             FROM branches b LEFT JOIN branch_stock bs ON bs.branch_id = b.id AND bs.product_id = ?
             WHERE b.active = 1 OR bs.quantity <> 0 ORDER BY b.id',
            [$productId]
        );
    }

    /** Ledger with filters. @return array{0: array, 1: \App\Core\Paginator} */
    public static function movements(?int $branchId, array $f, int $perPage = 50): array
    {
        $where = ['1=1'];
        $p = [];
        if ($branchId) { $where[] = 'm.branch_id = ?'; $p[] = $branchId; }
        if (!empty($f['product'])) { $where[] = 'm.product_id = ?'; $p[] = (int) $f['product']; }
        if (!empty($f['type']) && isset(self::TYPES[$f['type']])) { $where[] = 'm.type = ?'; $p[] = $f['type']; }
        if (!empty($f['from'])) { $where[] = 'm.created_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
        if (!empty($f['to'])) { $where[] = 'm.created_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
        if (!empty($f['q'])) {
            $where[] = '(pr.name LIKE ? OR pr.sku LIKE ?)';
            array_push($p, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        $w = implode(' AND ', $where);
        $from = 'FROM stock_movements m JOIN products pr ON pr.id = m.product_id JOIN branches b ON b.id = m.branch_id LEFT JOIN users u ON u.id = m.created_by';
        $total = (int) DB::value("SELECT COUNT(*) $from WHERE $w", $p);
        $pager = new \App\Core\Paginator($total, $perPage);
        $rows = DB::fetchAll(
            "SELECT m.*, pr.name AS product_name, pr.sku, b.name AS branch_name, u.full_name AS user_name
             $from WHERE $w ORDER BY m.id DESC LIMIT {$pager->limit} OFFSET {$pager->offset}",
            $p
        );
        return [$rows, $pager];
    }

    /** Products at or below their reorder level in a branch (null = all branches). */
    public static function lowStock(?int $branchId): array
    {
        $sql = 'SELECT p.id, p.sku, p.name, p.reorder_level, c.name AS category_name, b.id AS branch_id, b.name AS branch_name,
                       COALESCE(bs.quantity, 0) AS quantity
                FROM products p
                JOIN categories c ON c.id = p.category_id
                JOIN branches b ON b.active = 1' . ($branchId ? ' AND b.id = ?' : '') . '
                LEFT JOIN branch_stock bs ON bs.product_id = p.id AND bs.branch_id = b.id
                WHERE p.deleted_at IS NULL AND p.active = 1 AND p.track_stock = 1 AND p.reorder_level > 0
                  AND COALESCE(bs.quantity, 0) <= p.reorder_level
                ORDER BY (COALESCE(bs.quantity, 0) - p.reorder_level), p.name';
        return DB::fetchAll($sql, $branchId ? [$branchId] : []);
    }

    public static function lowStockCount(?int $branchId): int
    {
        return count(self::lowStock($branchId));
    }
}
