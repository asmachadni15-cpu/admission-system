<?php
declare(strict_types=1);

/**
 * Start the session for a panel. Admin and student/public use different session names,
 * so being logged into one never grants anything in the other.
 */
function session_boot(string $panel): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (PHP_SAPI === 'cli') {
        $_SESSION = [];   // scripts/tests: in-memory only, no real session
        return;
    }
    session_name($panel === 'admin' ? 'FPI_ADM' : 'FPI_STU');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)max(
        (int)config('security.admin_idle_seconds', 1800),
        (int)config('security.student_idle_seconds', 3600)
    ));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $idle = (int)config($panel === 'admin' ? 'security.admin_idle_seconds' : 'security.student_idle_seconds', 3600);
    if (isset($_SESSION['_last_seen']) && time() - (int)$_SESSION['_last_seen'] > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['_last_seen'] = time();
}

/** New session id after a privilege change (login). No-op outside a real session. */
function session_rotate(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/** Destroy the whole session and its cookie. */
function session_end(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies') && PHP_SAPI !== 'cli' && !headers_sent()) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $p['path'], 'domain' => $p['domain'],
            'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/* ---------- Flash messages ---------- */

/** $type: success | error | info | warning */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Returns and clears queued flash messages. */
function flash_pull(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $items;
}
