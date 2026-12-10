<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small router with per-route access control.
 *
 * Access values:
 *   'public' - anyone
 *   'guest'  - only for logged-out users (login page)
 *   'auth'   - any logged-in user
 *   '<perm>' - logged-in user whose role has that permission (see Permission)
 *
 * Path params: {id} matches digits, {any} matches a safe filename segment.
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, string $access = 'auth'): void
    {
        $this->add('GET', $path, $handler, $access);
    }

    public function post(string $path, array $handler, string $access = 'auth'): void
    {
        $this->add('POST', $path, $handler, $access);
    }

    private function add(string $method, string $path, array $handler, string $access): void
    {
        $regex = preg_replace(
            ['#\{id\}#', '#\{any\}#'],
            ['(\d+)', '([A-Za-z0-9_\-\.]+)'],
            rtrim($path, '/') ?: '/'
        );
        $this->routes[] = [$method, '#^' . $regex . '$#', $handler, $access];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = config('app.base_path');
        if ($base !== '' && strncmp($path, $base, strlen($base)) === 0) {
            $path = substr($path, strlen($base));
        }
        // Also accept direct hits on /public/index.php/...
        $path = preg_replace('#^/public(/index\.php)?#', '', $path);
        $path = rtrim($path, '/') ?: '/';

        $methodMismatch = false;
        foreach ($this->routes as [$m, $regex, $handler, $access]) {
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            if ($m !== $method) {
                $methodMismatch = true;
                continue;
            }
            array_shift($matches);
            $this->run($method, $handler, $access, $matches);
            return;
        }

        if ($methodMismatch) {
            View::renderError(405, 'Method not allowed.');
            return;
        }
        View::renderError(404, 'Page not found.');
    }

    private function run(string $method, array $handler, string $access, array $params): void
    {
        // --- Authentication / authorisation (server side, every request) ---
        if ($access === 'public') {
            // no auth required (e.g. shop logo on the login page)
        } elseif ($access === 'guest') {
            if (Auth::check()) {
                redirect('/');
            }
        } else {
            if (!Auth::check()) {
                if ($method === 'GET') {
                    Session::set('intended', $_SERVER['REQUEST_URI'] ?? '/');
                }
                redirect('/login');
            }
            if ($access !== 'auth' && !Auth::can($access)) {
                View::renderError(403, 'You do not have permission to access this page.');
                return;
            }
            // Force password change before anything else (except the change screen + logout)
            $u = Auth::user();
            if ($u['must_change_password'] && !in_array($handler[1], ['password', 'updatePassword', 'logout'], true)) {
                Session::flash('warning', 'Please set a new password before continuing.');
                redirect('/profile/password');
            }
        }

        // --- CSRF on every POST ---
        if ($method === 'POST' && !Csrf::verify()) {
            View::renderError(419, 'Your form expired or is invalid. Go back, refresh the page and try again.');
            return;
        }

        [$class, $action] = $handler;
        $controller = new $class();
        $controller->$action(...array_map('intval_if_numeric', $params));
    }
}
