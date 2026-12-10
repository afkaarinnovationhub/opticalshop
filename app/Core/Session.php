<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session handling + flash messages + old form input.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_name('MWOSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => (config('app.base_path') ?: '') . '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();

        // Flash values are removed only after they were actually read (see getFlash),
        // so background requests (favicon, AJAX) never swallow a message.
        register_shutdown_function([self::class, 'sweepFlash']);
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Keys read during this request; removed at shutdown. */
    private static array $readFlash = [];

    /** Store a value to show on the next page that reads it. */
    public static function flash(string $key, $value): void
    {
        $_SESSION['_flash'][$key] = $value;
        unset(self::$readFlash[$key]);
    }

    /** Read a flash value; it is discarded when this request ends. */
    public static function getFlash(string $key, $default = null)
    {
        if (isset($_SESSION['_flash']) && array_key_exists($key, $_SESSION['_flash'])) {
            self::$readFlash[$key] = true;
            return $_SESSION['_flash'][$key];
        }
        return $default;
    }

    /** Called after a full page is rendered: everything flashed has now been shown. */
    public static function markAllFlashRead(): void
    {
        foreach (array_keys($_SESSION['_flash'] ?? []) as $key) {
            self::$readFlash[$key] = true;
        }
    }

    public static function sweepFlash(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        foreach (array_keys(self::$readFlash) as $key) {
            unset($_SESSION['_flash'][$key]);
        }
    }
}
