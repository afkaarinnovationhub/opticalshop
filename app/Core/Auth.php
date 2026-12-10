<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Authentication + branch context.
 *
 * Branch rules:
 *  - Doctor / Cashier always work in their own branch.
 *  - Admin can pick a branch from the top bar, or "All branches" (null)
 *    for read-only overviews like reports.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    /** Attempt login. Returns null on success, or an error message. */
    public static function attempt(string $username, string $password): ?string
    {
        $generic = 'Invalid username or password.';
        $user = User::findByUsername($username);

        if (!$user) {
            password_verify($password, '$2y$10$Eyqe2zYmyhFx6WTCrHRqDuwa7igMcqZMtQRKmQdPck4LRlcfNudTq'); // timing equaliser
            AuditLog::log('login.failed', 'user', null, ['username' => $username]);
            return $generic;
        }
        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            return 'Account temporarily locked after too many failed attempts. Try again later.';
        }
        if (!password_verify($password, $user['password_hash'])) {
            User::registerFailedLogin((int) $user['id']);
            AuditLog::log('login.failed', 'user', (int) $user['id'], ['username' => $username], (int) $user['branch_id'], (int) $user['id']);
            return $generic;
        }
        if (!$user['active']) {
            return 'This account is disabled. Contact the administrator.';
        }
        if ($user['role'] !== 'admin' && !$user['branch_active']) {
            return 'Your branch is inactive. Contact the administrator.';
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::setPassword((int) $user['id'], $password, (bool) $user['must_change_password']);
        }

        Session::regenerate();
        Csrf::refresh();
        Session::set('user_id', (int) $user['id']);
        Session::set('branch_id', (int) $user['branch_id']);
        Session::set('last_activity', time());
        User::registerSuccessfulLogin((int) $user['id']);

        self::$loaded = false;
        AuditLog::log('login', 'user', (int) $user['id']);
        return null;
    }

    public static function logout(): void
    {
        if (self::check()) {
            AuditLog::log('logout', 'user', self::id());
        }
        Session::destroy();
        self::$user = null;
        self::$loaded = true;
    }

    /** Is someone logged in (and not idle-timed-out / disabled)? */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $id = Session::get('user_id');
        if (!$id) {
            return null;
        }

        // Idle timeout
        $timeout = config('session.timeout_minutes') * 60;
        $last = (int) Session::get('last_activity', 0);
        if ($timeout > 0 && $last && (time() - $last) > $timeout) {
            Session::destroy();
            Session::start();
            Session::flash('error', 'Your session expired. Please log in again.');
            return null;
        }
        Session::set('last_activity', time());

        // Re-load user every request so disabling an account takes effect immediately.
        $user = User::find((int) $id);
        if (!$user || !$user['active'] || ($user['role'] !== 'admin' && !$user['branch_active'])) {
            Session::destroy();
            Session::start();
            return null;
        }
        self::$user = $user;
        return $user;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function can(string $permission): bool
    {
        return Permission::allows(self::role(), $permission);
    }

    /**
     * Current working branch id. For admins this may be null = "All branches".
     */
    public static function branchId(): ?int
    {
        $u = self::user();
        if (!$u) {
            return null;
        }
        if ($u['role'] !== 'admin') {
            return (int) $u['branch_id'];
        }
        $b = Session::get('branch_id');
        return $b ? (int) $b : null;
    }

    /** Admin only: switch working branch (null = all branches). */
    public static function switchBranch(?int $branchId): void
    {
        if (self::isAdmin()) {
            Session::set('branch_id', $branchId);
        }
    }

    /**
     * Branch id that list queries must be limited to.
     * Non-admins: always their own branch. Admin: selected branch, or null (all).
     */
    public static function scopeBranchId(): ?int
    {
        return self::branchId();
    }
}
