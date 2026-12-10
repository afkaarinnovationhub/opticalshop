<?php
/**
 * Front controller - the only PHP file reachable from the web.
 */
declare(strict_types=1);

define('BASE_DIR', dirname(__DIR__));

require BASE_DIR . '/app/bootstrap.php';

// Basic security headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$router = new App\Core\Router();
require BASE_DIR . '/routes/web.php';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
