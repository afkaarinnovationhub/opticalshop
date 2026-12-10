<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Renders PHP templates from app/Views inside a layout.
 * Inside a view, $title sets the page title and all $data keys are variables.
 */
final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'app'): void
    {
        if ($layout === 'app' && is_modal_request()) {
            $layout = 'modal'; // same page, rendered without sidebar/header for the popup
        }
        $content = self::capture($view, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        echo self::capture('layouts/' . $layout, array_merge($data, ['content' => $content]));
        Session::markAllFlashRead();
    }

    public static function capture(string $view, array $data = []): string
    {
        $file = BASE_DIR . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function renderError(int $code, string $message): void
    {
        if (!headers_sent()) {
            // 419 is not a standard status - Apache turns it into 500, so send 400.
            http_response_code($code === 419 ? 400 : $code);
        }
        $titles = [403 => 'Access denied', 404 => 'Not found', 405 => 'Not allowed', 419 => 'Session expired', 500 => 'Server error'];
        $layout = ($code !== 500 && Auth::check()) ? 'app' : 'auth';
        try {
            self::render('errors/error', [
                'title'   => $titles[$code] ?? 'Error',
                'code'    => $code,
                'message' => $message,
            ], $layout);
        } catch (\Throwable $e) {
            echo '<h1>' . $code . '</h1><p>' . e($message) . '</p>';
        }
    }
}
