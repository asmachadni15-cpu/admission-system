<?php
declare(strict_types=1);

/** Read a config value using dot notation: config('db.host'). */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** HTML-escape for output. */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Decorative IcoFont icon (https://icofont.com): icon('home'). Always pair it with text or an aria-label. */
function icon(string $name, string $class = ''): string
{
    return '<i class="icofont-' . e($name) . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true"></i>';
}

/** Absolute URL path for an app path: url('student/login.php'). */
function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/**
 * URL prefix of the app without a trailing slash: '' at a domain root, '/admission-system' in a sub-folder.
 * Set app.base_path in config.php to override the detection.
 */
function base_path(): string
{
    static $base = null;
    return $base ??= rtrim((string)config('app.base_path', ''), '/')
        ?: detect_base_path((string)($_SERVER['SCRIPT_NAME'] ?? ''), (string)($_SERVER['SCRIPT_FILENAME'] ?? ''), APP_ROOT);
}

/** Strip the script's path inside the project (e.g. '/admin/login.php') from its URL path. */
function detect_base_path(string $scriptName, string $scriptFile, string $root): string
{
    $file = str_replace('\\', '/', (string)realpath($scriptFile));
    $root = rtrim(str_replace('\\', '/', (string)realpath($root)), '/');
    if ($file === '' || $root === '' || strncasecmp($file, $root . '/', strlen($root) + 1) !== 0) {
        return '';
    }
    $inside = substr($file, strlen($root)); // '/admin/login.php'
    if (strcasecmp(substr($scriptName, -strlen($inside)), $inside) !== 0) {
        return '';
    }
    $prefix = substr($scriptName, 0, -strlen($inside));
    return implode('/', array_map('rawurlencode', explode('/', $prefix)));
}

/** URL of a static asset, with a cache-busting version. */
function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . ltrim($path, '/')) . $v;
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#i', $path) ? url('') : url($path);
    header('Location: ' . $target);
    exit;
}

/** True when the request comes from our JavaScript, which expects JSON back. */
function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/** Client IP. Only REMOTE_ADDR is trusted (forwarded headers are spoofable). */
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed POST value. */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Render an app/views/*.php file with variables. */
function render(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require APP_PATH . '/views/' . $view . '.php';
}

function http_error(int $code, ?string $message = null): never
{
    http_response_code($code);
    $fallback = [
        400 => 'Bad request', 403 => 'Forbidden', 404 => 'Page not found',
        419 => 'Session expired', 429 => 'Too many requests', 500 => 'Something went wrong',
    ];
    $msg = $message ?? (function_exists('t') && PANEL !== 'admin'
        ? t('error.' . $code, [], $fallback[$code] ?? 'Error')
        : ($fallback[$code] ?? 'Error'));
    render('partials/error', ['code' => $code, 'message' => $msg]);
    exit;
}

function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; "
        . "script-src 'self'; font-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header('Cache-Control: no-store');
}

/* ---------- Bangla / English digit helpers ---------- */

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

/** 123 -> ১২৩ */
function bn_digits(string|int|float|null $value): string
{
    return str_replace(range(0, 9), BN_DIGITS, (string)$value);
}

/** ১২৩ -> 123 (use on user input before validating numbers). */
function en_digits(string $value): string
{
    return str_replace(BN_DIGITS, range(0, 9), $value);
}

/** Display digits according to the current panel (Bangla for students, plain for admin). */
function num(string|int|float|null $value): string
{
    return PANEL === 'admin' ? (string)$value : bn_digits($value);
}

/** Format a Y-m-d[ H:i:s] date as d/m/Y (digits localised). */
function format_date(?string $date, bool $withTime = false): string
{
    if ($date === null || $date === '' || str_starts_with($date, '0000')) {
        return '';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '';
    }
    return num(date($withTime ? 'd/m/Y h:i A' : 'd/m/Y', $ts));
}

/** Taka amount for display, e.g. 500 -> "৫০০ টাকা" (student) / "BDT 500" (admin). */
function money(string|int|float|null $amount): string
{
    $value = (float)$amount;
    return t('common.money', ['amount' => num(number_format($value, floor($value) === $value ? 0 : 2))]);
}

/* ---------- Status badges (labels from the language file) ---------- */

function status_badge(string $status): string
{
    $class = [
        'pending' => 'badge-amber', 'under_review' => 'badge-blue', 'approved' => 'badge-green',
        'rejected' => 'badge-red', 'waitlisted' => 'badge-gray',
    ][$status] ?? 'badge-gray';
    $name = [
        'pending' => 'sand-clock', 'under_review' => 'search-document', 'approved' => 'check-circled',
        'rejected' => 'close-circled', 'waitlisted' => 'listing-box',
    ][$status] ?? 'info-circle';
    return '<span class="' . $class . '">' . icon($name, 'mr-1') . te('status.' . $status) . '</span>';
}

function payment_badge(string $status): string
{
    $class = ['rejected' => 'badge-red', 'submitted' => 'badge-amber', 'verified' => 'badge-green'][$status] ?? 'badge-gray';
    $name = ['rejected' => 'close-circled', 'submitted' => 'sand-clock', 'verified' => 'check-circled'][$status] ?? 'info-circle';
    return '<span class="' . $class . '">' . icon($name, 'mr-1') . te('payment.' . $status) . '</span>';
}

/* ---------- Security key ---------- */

/** Random, unambiguous (no 0/O/1/I/L) security key. */
function generate_security_key(?int $length = null): string
{
    $length ??= (int)config('security.key_length', 8);
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $key = '';
    for ($i = 0; $i < $length; $i++) {
        $key .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $key;
}

/** Show a key as XXXX-XXXX. */
function format_security_key(string $key): string
{
    return implode('-', str_split($key, 4));
}

/** Canonical form used for hashing/verifying: upper-case alphanumerics only. */
function normalize_security_key(string $input): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', en_digits($input)) ?? '');
}

/* ---------- Old input ---------- */

function flash_old(array $data): void
{
    unset($data['_csrf'], $data['security_key'], $data['password']);
    $_SESSION['_old'] = $data;
}

function old(string $key, string $default = ''): string
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }
    $v = $old[$key] ?? $default;
    return is_string($v) ? $v : $default;
}
