<?php
/**
 * Application bootstrap: autoloader, environment, error handling, session.
 * Included by public/index.php before routing.
 */
declare(strict_types=1);

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

// --- Minimal PSR-4 autoloader: "App\Foo\Bar" => app/Foo/Bar.php ----------
spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = BASE_DIR . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_DIR . '/app/Core/helpers.php';

// --- Environment & config ------------------------------------------------
App\Core\Env::load(BASE_DIR . '/.env');
$GLOBALS['config'] = require BASE_DIR . '/config/config.php';

date_default_timezone_set(config('app.timezone'));

// --- Error handling ------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_DIR . '/storage/logs/php-error.log');

set_exception_handler(function (Throwable $e): void {
    App\Core\Logger::error($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if ($e instanceof App\Core\DatabaseUnavailableException) {
        // Standalone page: the normal layout needs the database itself.
        if (!headers_sent()) {
            http_response_code(503);
            header('Retry-After: 30');
        }
        $detail = config('app.debug') ? '<p style="margin-top:1rem;font:12px monospace;color:#737373">' . e($e->getMessage()) . '</p>' : '';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Database unavailable</title></head>'
            . '<body style="font-family:system-ui,sans-serif;background:#f4f4f4;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center">'
            . '<div style="background:#fff;border:1px solid #e6e6e6;border-radius:12px;padding:2rem;max-width:30rem;text-align:center">'
            . '<h1 style="font-size:1.25rem;color:#141414;margin:0 0 .5rem">Cannot reach the database</h1>'
            . '<p style="color:#525252;margin:0">The MySQL server is not running or not accepting connections. '
            . 'Start MySQL (e.g. in the XAMPP Control Panel) and then reload this page.</p>'
            . $detail
            . '<a href="" style="display:inline-block;margin-top:1.25rem;background:#141414;color:#fff;padding:.5rem 1rem;border-radius:8px;text-decoration:none">Reload</a>'
            . '</div></body></html>';
        return;
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (config('app.debug')) {
        echo '<pre style="padding:1rem;background:#fee;color:#900;white-space:pre-wrap">'
            . e(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString())
            . '</pre>';
    } else {
        App\Core\View::renderError(500, 'Something went wrong. Please try again or contact the administrator.');
    }
});

// --- Session -------------------------------------------------------------
App\Core\Session::start();
