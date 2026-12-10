<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class PaymentMethod
{
    public static function all(bool $activeOnly = false): array
    {
        return DB::fetchAll(
            'SELECT * FROM payment_methods' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY sort_order, name'
        );
    }

    public static function find(int $id): ?array
    {
        return DB::fetch('SELECT * FROM payment_methods WHERE id = ?', [$id]);
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (bool) DB::value('SELECT 1 FROM payment_methods WHERE name = ? AND id <> ?', [$name, $exceptId ?? 0]);
    }

    public static function create(string $name): int
    {
        $order = (int) DB::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM payment_methods');
        return DB::insert('payment_methods', ['name' => $name, 'sort_order' => $order]);
    }

    public static function update(int $id, array $data): void
    {
        DB::update('payment_methods', $id, $data);
    }
}
