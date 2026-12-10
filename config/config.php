<?php
/**
 * Central configuration. Values come from .env (see .env.example).
 * Lives outside /public so it is never web-accessible.
 */
use App\Core\Env;

$appUrl = rtrim((string) Env::get('APP_URL', 'http://localhost'), '/');

return [
    'app' => [
        'name'      => Env::get('APP_NAME', 'Optical Shop'),
        'url'       => $appUrl,
        // Path part of APP_URL, e.g. "/opticalshop" (empty when served at domain root)
        'base_path' => rtrim((string) (parse_url($appUrl, PHP_URL_PATH) ?? ''), '/'),
        'env'       => Env::get('APP_ENV', 'production'),
        'debug'     => Env::bool('APP_DEBUG', false),
        'timezone'  => Env::get('APP_TIMEZONE', 'Africa/Mogadishu'),
    ],
    'db' => [
        'host'     => Env::get('DB_HOST', '127.0.0.1'),
        'port'     => (int) Env::get('DB_PORT', '3306'),
        'database' => Env::get('DB_DATABASE', 'opticalshop'),
        'username' => Env::get('DB_USERNAME', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
    ],
    'session' => [
        'timeout_minutes' => (int) Env::get('SESSION_TIMEOUT', '60'),
    ],
    'auth' => [
        'max_attempts' => (int) Env::get('LOGIN_MAX_ATTEMPTS', '5'),
        'lock_minutes' => (int) Env::get('LOGIN_LOCK_MINUTES', '15'),
    ],
    'uploads' => [
        'dir'          => BASE_DIR . '/storage/uploads',
        'max_logo_kb'  => 2048,
        'logo_mimes'   => ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'],
    ],
];
