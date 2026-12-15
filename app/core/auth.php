<?php
declare(strict_types=1);

/* ======================================================================
 * Rate limiting (table login_attempts) — failed attempts only
 * ==================================================================== */

function login_locked(string $scope, string $identifier): bool
{
    $minutes = (int)config('security.lockout_minutes', 15);
    $since = date('Y-m-d H:i:s', time() - $minutes * 60);

    $byIdent = (int)db_value(
        'SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND identifier = ? AND created_at >= ?',
        [$scope, $identifier, $since]
    );
    if ($byIdent >= (int)config('security.max_attempts', 5)) {
        return true;
    }
    $byIp = (int)db_value(
        'SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND ip = ? AND created_at >= ?',
        [$scope, client_ip(), $since]
    );
    return $byIp >= (int)config('security.max_attempts_ip', 20);
}

function login_failed(string $scope, string $identifier): void
{
    db_query(
        'INSERT INTO login_attempts (scope, identifier, ip) VALUES (?, ?, ?)',
        [$scope, substr($identifier, 0, 100), client_ip()]
    );
    // Opportunistic cleanup of old rows.
    if (random_int(1, 50) === 1) {
        db_query('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}

function login_succeeded(string $scope, string $identifier): void
{
    db_query('DELETE FROM login_attempts WHERE scope = ? AND identifier = ?', [$scope, $identifier]);
}

/**
 * Public registration throttle (per IP): true when this IP already submitted too many applications recently.
 * Each submission that reaches the upload/insert stage is recorded with register_attempt().
 */
function register_throttled(): bool
{
    $since = date('Y-m-d H:i:s', time() - (int)config('security.register_window_minutes', 60) * 60);
    $n = (int)db_value(
        "SELECT COUNT(*) FROM login_attempts WHERE scope = 'register' AND ip = ? AND created_at >= ?",
        [client_ip(), $since]
    );
    return $n >= (int)config('security.max_registrations_ip', 10);
}

function register_attempt(): void
{
    login_failed('register', 'ip');
}

/** Verify against a dummy hash so "unknown user" takes as long as "wrong password". */
function dummy_verify(string $secret): void
{
    static $hash = null;
    $hash ??= password_hash('dummy-secret', PASSWORD_DEFAULT);
    password_verify($secret, $hash);
}

/** Stored in the session at login; when the hash changes (new key / password) the session stops being valid. */
function auth_fingerprint(string $hash): string
{
    return hash('sha256', $hash);
}

/* ======================================================================
 * Student (identified by SSC passing year + SSC roll + security key)
 * ==================================================================== */

/**
 * @return true|string true on success, otherwise an error code: 'locked' | 'invalid'
 */
function student_login(string $year, string $roll, string $key): true|string
{
    $year = en_digits(trim($year));
    $roll = en_digits(trim($roll));
    $key  = normalize_security_key($key);
    $ident = $year . ':' . $roll;

    if (!preg_match('/^(19|20)\d{2}$/', $year) || !preg_match('/^\d{1,20}$/', $roll) || $key === '') {
        return 'invalid';
    }
    if (login_locked('student', $ident)) {
        return 'locked';
    }

    $rows = db_all(
        'SELECT id, security_key_hash FROM applications
         WHERE ssc_year = ? AND ssc_roll = ? AND deleted_at IS NULL ORDER BY id DESC',
        [(int)$year, $roll]
    );
    $matched = null;
    foreach ($rows as $row) {
        if (password_verify($key, $row['security_key_hash'])) {
            $matched = (int)$row['id'];
            $fingerprint = auth_fingerprint($row['security_key_hash']);
            break;
        }
    }
    if ($matched === null) {
        if (!$rows) {
            dummy_verify($key);
        }
        login_failed('student', $ident);
        return 'invalid';
    }

    login_succeeded('student', $ident);
    session_rotate();
    $_SESSION['student_id'] = $matched;
    $_SESSION['student_auth'] = $fingerprint;
    unset($_SESSION['_csrf']);
    return true;
}

/** Logged-in student's application row (without the key hash), or null. */
function current_student(): ?array
{
    static $cache = [];
    $id = $_SESSION['student_id'] ?? null;
    if (!$id) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $row = db_row('SELECT * FROM applications WHERE id = ? AND deleted_at IS NULL', [(int)$id]);
        if ($row && !hash_equals(auth_fingerprint($row['security_key_hash']), (string)($_SESSION['student_auth'] ?? ''))) {
            $row = null;
        }
        if ($row) {
            unset($row['security_key_hash']);
        }
        $cache[$id] = $row;
    }
    if ($cache[$id] === null) {
        unset($_SESSION['student_id']);
    }
    return $cache[$id];
}

function require_student(): array
{
    $s = current_student();
    if ($s === null) {
        flash('info', t('auth.login_required'));
        redirect('student/login.php');
    }
    return $s;
}

function student_logout(): void
{
    session_end();
}

/* ======================================================================
 * Admin (username + password)
 * ==================================================================== */

/**
 * @return true|string true on success, otherwise 'locked' | 'invalid'
 */
function admin_login(string $username, string $password): true|string
{
    $username = strtolower(trim($username));
    if ($username === '' || $password === '' || strlen($password) > 200) {
        return 'invalid';
    }
    if (login_locked('admin', $username)) {
        return 'locked';
    }

    $admin = db_row('SELECT id, password_hash, is_active FROM admins WHERE username = ?', [$username]);
    if (!$admin) {
        dummy_verify($password);
    }
    if (!$admin || !(int)$admin['is_active'] || !password_verify($password, $admin['password_hash'])) {
        login_failed('admin', $username);
        return 'invalid';
    }

    login_succeeded('admin', $username);
    $hash = $admin['password_hash'];
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [$hash, $admin['id']]);
    }
    db_query('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$admin['id']]);
    session_rotate();
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_auth'] = auth_fingerprint($hash);
    unset($_SESSION['_csrf']);
    return true;
}

function current_admin(): ?array
{
    static $cache = [];
    $id = $_SESSION['admin_id'] ?? null;
    if (!$id) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $row = db_row(
            'SELECT id, username, full_name, email, role, password_hash FROM admins WHERE id = ? AND is_active = 1',
            [(int)$id]
        );
        if ($row && !hash_equals(auth_fingerprint($row['password_hash']), (string)($_SESSION['admin_auth'] ?? ''))) {
            $row = null;
        }
        if ($row) {
            unset($row['password_hash']);
        }
        $cache[$id] = $row;
    }
    if ($cache[$id] === null) {
        unset($_SESSION['admin_id']);
    }
    return $cache[$id];
}

/**
 * What each admin role may do, besides what every role can: sign in, view applications, documents, printable
 * forms and receipts, and the financial report, and change their own password.
 *   manage              settings, sessions and fee, master data, admin users, activity log
 *   status.change       approve / reject / waitlist an application
 *   payments.review     verify or reject the bank receipt of the admission fee
 *   keys.regenerate     issue a new student security key
 *   applications.export CSV export of applicants
 */
const ADMIN_PERMISSIONS = [
    'admin'     => ['manage', 'status.change', 'payments.review', 'keys.regenerate', 'applications.export'],
    'admission' => ['status.change', 'payments.review', 'keys.regenerate', 'applications.export'],
    'accounts'  => ['payments.review'],
    'readonly'  => [],
];

/** Whether an admin role (default: the signed-in admin) has a permission from ADMIN_PERMISSIONS. */
function admin_can(string $permission, ?array $admin = null): bool
{
    $admin ??= current_admin();
    return $admin !== null && in_array($permission, ADMIN_PERMISSIONS[$admin['role']] ?? [], true);
}

/** @param string|null $permission require this permission (see ADMIN_PERMISSIONS); null = any admin */
function require_admin(?string $permission = null): array
{
    $a = current_admin();
    if ($a === null) {
        flash('info', t('auth.login_required'));
        redirect('admin/login.php');
    }
    if ($permission !== null && !admin_can($permission, $a)) {
        http_error(403);
    }
    return $a;
}

function admin_logout(): void
{
    session_end();
}

/** Record an admin action in activity_logs. */
function log_activity(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
{
    db_query(
        'INSERT INTO activity_logs (admin_id, action, entity, entity_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)',
        [$_SESSION['admin_id'] ?? null, $action, $entity, $entityId, $details, client_ip()]
    );
}
