<?php
/**
 * Global helper functions used by controllers and views.
 */
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

/** Read a config value using dot notation, e.g. config('app.debug'). */
function config(string $key, $default = null)
{
    $value = $GLOBALS['config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Escape output for HTML. ALWAYS use this when printing data in views. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an app URL from a path, e.g. url('/users') => /opticalshop/users */
function url(string $path = '/', array $query = []): string
{
    $u = config('app.base_path') . '/' . ltrim($path, '/');
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u === '' ? '/' : $u;
}

/** URL to a file in /public (css, js, images). */
function asset(string $path): string
{
    return config('app.base_path') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    $base = (string) config('app.base_path');
    if (preg_match('#^https?://#', $path) || ($base !== '' && str_starts_with($path, $base . '/'))) {
        $target = $path; // already a full URL / already includes the base path (e.g. customer_url())
    } else {
        $target = url($path);
    }
    header('Location: ' . $target);
    exit;
}

/** Redirect back to the referring page (same host only), or a fallback. */
/**
 * Is this request coming from the in-page modal (public/assets/js/modal.js)?
 * Modal requests get pages without the sidebar/header layout.
 */
function is_modal_request(): bool
{
    return ($_SERVER['HTTP_X_MODAL'] ?? '') === '1';
}

/**
 * A record was created in a popup opened with [data-modal-pick] (e.g. "+ New product"
 * on Receive goods): hand it back to the page as JSON and stop. No-op otherwise.
 */
function modal_created(array $payload): void
{
    if (($_SERVER['HTTP_X_MODAL_PICK'] ?? '') !== '1') {
        return;
    }
    header('X-Modal-Created: ' . rawurlencode((string) json_encode($payload)));
    echo '<div data-modal-fragment></div>';
    exit;
}

function back(string $fallback = '/'): void
{
    // Inside the modal the referer is the page behind it, so always use the explicit fallback.
    if (is_modal_request()) {
        redirect($fallback);
    }
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

/** Previous form input after a validation error. */
function old(string $key, $default = '')
{
    $old = Session::getFlash('old', []);
    return array_key_exists($key, $old) ? $old[$key] : $default;
}

/** Validation error message for a field (or null). */
function error_for(string $key): ?string
{
    return Session::getFlash('errors', [])[$key] ?? null;
}

function flash(string $type, string $message): void
{
    Session::flash($type, $message);
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

/** Money in USD, e.g. $1,234.50 */
function money($amount): string
{
    $amount = (float) ($amount ?? 0);
    return ($amount < 0 ? '-$' : '$') . number_format(abs($amount), 2);
}

function format_date(?string $date, string $format = 'd M Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

function format_datetime(?string $date): string
{
    return format_date($date, 'd M Y, H:i');
}

/** Router helper: route params arrive as strings; convert digits to int. */
function intval_if_numeric($v)
{
    return (is_string($v) && ctype_digit($v)) ? (int) $v : $v;
}

/** Request input (POST first, then GET), trimmed. */
function input(string $key, $default = null)
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

/** Highlight the active sidebar link. */
function is_active_path(string $prefix): bool
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = config('app.base_path');
    if ($base !== '' && strncmp($path, $base, strlen($base)) === 0) {
        $path = substr($path, strlen($base));
    }
    $path = rtrim($path, '/') ?: '/';
    if ($prefix === '/') {
        return $path === '/';
    }
    return $path === $prefix || strncmp($path, $prefix . '/', strlen($prefix) + 1) === 0;
}

/** Shop setting shortcut, e.g. setting('shop_name'). */
function setting(string $key, $default = null)
{
    return \App\Models\Setting::get($key, $default);
}

/** CSS classes for a form input, adding the error style when the field failed validation. */
function input_class(string $field, string $extra = ''): string
{
    return trim('input ' . (error_for($field) ? 'input-error ' : '') . $extra);
}

/** Error message markup under a field. */
function field_error(string $field): string
{
    $msg = error_for($field);
    return $msg ? '<p class="field-error">' . e($msg) . '</p>' : '';
}

/** Store phone numbers without spaces/dashes so search by phone is reliable. */
function normalize_phone(?string $phone): ?string
{
    $p = preg_replace('/[\s\-\.\(\)]/', '', (string) $phone);
    return $p === '' ? null : $p;
}

/** Customer's current age: from date of birth, or age at registration + years since. */
function customer_age(array $c): ?int
{
    if (!empty($c['date_of_birth'])) {
        return (int) (new DateTime($c['date_of_birth']))->diff(new DateTime('today'))->y;
    }
    if ($c['age'] !== null && $c['age'] !== '') {
        $years = (int) (new DateTime(substr((string) $c['created_at'], 0, 10)))->diff(new DateTime('today'))->y;
        return (int) $c['age'] + $years;
    }
    return null;
}

/** Customer profile URL by customer code (e.g. /customers/C-000123) - no internal ids in the address bar. */
function customer_url(int $id): string
{
    return url('/customers/' . \App\Models\Customer::code($id));
}
