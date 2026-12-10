<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class User
{
    private const SELECT = 'SELECT u.*, b.name AS branch_name, b.code AS branch_code, b.active AS branch_active
                            FROM users u JOIN branches b ON b.id = u.branch_id';

    public static function find(int $id): ?array
    {
        return DB::fetch(self::SELECT . ' WHERE u.id = ?', [$id]);
    }

    public static function findByUsername(string $username): ?array
    {
        return DB::fetch(self::SELECT . ' WHERE u.username = ?', [$username]);
    }

    /** List users, optionally filtered by branch / role / search text. */
    public static function list(?int $branchId = null, ?string $role = null, ?string $q = null): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $p = [];
        if ($branchId) {
            $sql .= ' AND u.branch_id = ?';
            $p[] = $branchId;
        }
        if ($role) {
            $sql .= ' AND u.role = ?';
            $p[] = $role;
        }
        if ($q) {
            $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ? OR u.phone LIKE ?)';
            $like = '%' . $q . '%';
            array_push($p, $like, $like, $like);
        }
        return DB::fetchAll($sql . ' ORDER BY u.active DESC, u.full_name', $p);
    }

    public static function usernameExists(string $username, ?int $exceptId = null): bool
    {
        return (bool) DB::value(
            'SELECT 1 FROM users WHERE username = ? AND id <> ?',
            [$username, $exceptId ?? 0]
        );
    }

    public static function countActiveAdmins(?int $exceptId = null): int
    {
        return (int) DB::value(
            "SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1 AND id <> ?",
            [$exceptId ?? 0]
        );
    }

    public static function create(array $data): int
    {
        return DB::insert('users', $data);
    }

    public static function update(int $id, array $data): void
    {
        DB::update('users', $id, $data);
    }

    public static function setPassword(int $id, string $password, bool $mustChange = false): void
    {
        DB::update('users', $id, [
            'password_hash'        => password_hash($password, PASSWORD_DEFAULT),
            'must_change_password' => $mustChange ? 1 : 0,
            'failed_attempts'      => 0,
            'locked_until'         => null,
        ]);
    }

    public static function registerFailedLogin(int $id): void
    {
        $max = (int) config('auth.max_attempts');
        $lock = (int) config('auth.lock_minutes');
        // An expired lock starts a fresh count.
        DB::query('UPDATE users SET failed_attempts = 0, locked_until = NULL
                   WHERE id = ? AND locked_until IS NOT NULL AND locked_until <= NOW()', [$id]);
        // (MySQL evaluates SET left-to-right, so the IF sees the incremented count.)
        DB::query(
            'UPDATE users SET failed_attempts = failed_attempts + 1,
                    locked_until = IF(failed_attempts >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), locked_until)
             WHERE id = ?',
            [$max, $lock, $id]
        );
    }

    public static function registerSuccessfulLogin(int $id): void
    {
        DB::query('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$id]);
    }
}
