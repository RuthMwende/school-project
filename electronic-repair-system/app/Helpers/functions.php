<?php
/**
 * Global helper functions available in controllers and views.
 */
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\Setting;

// ---------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------
function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    return ($value === false || $value === null) ? $default : (string) $value;
}

function config(string $file): array
{
    static $cache = [];
    return $cache[$file] ??= require BASE_PATH . "/config/$file.php";
}

/** A value from the system_settings table (business name, M-Pesa till, ...). */
function setting(string $key, string $default = ''): string
{
    return Setting::get($key, $default);
}

// ---------------------------------------------------------------------
// Output escaping (XSS protection) - use for EVERY value printed in HTML
// ---------------------------------------------------------------------
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------------
// URLs and redirects
// ---------------------------------------------------------------------
/** Base URL of the public folder, e.g. "/electronic-repair-system/public". */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $base;
}

/** url('customers/5') -> "/electronic-repair-system/public/customers/5" (+ optional query). */
function url(string $path = '', array $query = []): string
{
    $u = base_url() . '/' . ltrim($path, '/');
    $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;   // cache-busting after edits
    return base_url() . '/assets/' . ltrim($path, '/') . '?v=' . $version;
}

/** Current URL with some query parameters changed (used by filters and pagination). */
function url_with(array $changes): string
{
    $q = array_merge($_GET, $changes);
    unset($q['route']);
    $path = $_GET['route'] ?? '';
    return url($path, $q);
}

function redirect(string $path, array $query = []): never
{
    header('Location: ' . (str_starts_with($path, '/') ? $path : url($path, $query)));
    exit;
}

/** Go back to the previous page (only within this site). */
function back(string $fallback = 'dashboard'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

// ---------------------------------------------------------------------
// Forms: CSRF, old input, field errors, flash messages
// ---------------------------------------------------------------------
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function csrf_token(): string
{
    return Csrf::token();
}

/** Data flashed by the previous request (old input / errors), read once and cached. */
function flash_bag(string $key): array
{
    static $bags = [];
    return $bags[$key] ??= (array) Session::pullFlash($key, []);
}

/** Value typed previously (after a failed validation) or the record's current value. */
function old(string $key, mixed $default = ''): string
{
    $old = flash_bag('old');
    return (string) ($old[$key] ?? $default ?? '');
}

function field_error(string $field): string
{
    $errors = flash_bag('errors');
    return isset($errors[$field]) ? '<div class="field-error">' . e($errors[$field]) . '</div>' : '';
}

function has_error(string $field): string
{
    return isset(flash_bag('errors')[$field]) ? ' is-invalid' : '';
}

function flash_success(string $message): void
{
    Session::flash('success', $message);
}

function flash_error(string $message): void
{
    Session::flash('error', $message);
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked(mixed $value): string
{
    return $value ? ' checked' : '';
}

function input(string $key, mixed $default = null): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function query(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// ---------------------------------------------------------------------
// Authentication shortcuts for views
// ---------------------------------------------------------------------
function auth(): ?array
{
    return Auth::user();
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

// ---------------------------------------------------------------------
// Formatting
// ---------------------------------------------------------------------
function money(mixed $amount, bool $withCurrency = true): string
{
    $s = number_format((float) $amount, 2);
    return $withCurrency ? setting('currency', 'KES') . ' ' . $s : $s;
}

function fmt_date(?string $date): string
{
    return $date ? date('d M Y', strtotime($date)) : '—';
}

function fmt_datetime(?string $date): string
{
    return $date ? date('d M Y, H:i', strtotime($date)) : '—';
}

function time_ago(?string $date): string
{
    if (!$date) {
        return '';
    }
    $diff = time() - strtotime($date);
    return match (true) {
        $diff < 60     => 'just now',
        $diff < 3600   => floor($diff / 60) . ' min ago',
        $diff < 86400  => floor($diff / 3600) . ' h ago',
        $diff < 604800 => floor($diff / 86400) . ' d ago',
        default        => fmt_date($date),
    };
}

function days_since(?string $date): int
{
    return $date ? (int) floor((time() - strtotime($date)) / 86400) : 0;
}

/** Coloured badge for a repair status code. */
function status_badge(string $code, ?string $label = null): string
{
    $map = App\Models\RepairJob::statuses();
    $label ??= $map[$code]['label'] ?? ucwords(str_replace('_', ' ', $code));
    $colour = $map[$code]['colour'] ?? 'slate';
    return '<span class="badge badge-' . e($colour) . '">' . e($label) . '</span>';
}

/** Badge for other small enumerations (payment status, quotation status ...). */
function badge(string $value, ?string $label = null): string
{
    $colours = [
        'paid' => 'green', 'partially_paid' => 'amber', 'unpaid' => 'red', 'void' => 'dark',
        'pending' => 'amber', 'approved' => 'green', 'rejected' => 'red',
        'requested' => 'amber', 'issued' => 'green', 'returned' => 'slate',
        'ordered' => 'blue', 'received' => 'green', 'cancelled' => 'red',
        'active' => 'green', 'inactive' => 'slate', 'archived' => 'slate',
        'low' => 'slate', 'normal' => 'blue', 'high' => 'orange', 'urgent' => 'red',
        'cash' => 'green', 'mpesa' => 'teal', 'bank_transfer' => 'indigo',
        'reversed' => 'red',
    ];
    $label ??= ucwords(str_replace('_', ' ', $value === 'mpesa' ? 'M-Pesa' : $value));
    return '<span class="badge badge-' . ($colours[$value] ?? 'slate') . '">' . e($label) . '</span>';
}

function payment_method_label(string $m): string
{
    return ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank_transfer' => 'Bank transfer'][$m] ?? $m;
}

/** Is the current route under this path? (highlights the sidebar link) */
function nav_active(string $prefix): string
{
    $route = trim($_GET['route'] ?? '', '/');
    return ($route === $prefix || str_starts_with($route, $prefix . '/')) ? ' active' : '';
}
