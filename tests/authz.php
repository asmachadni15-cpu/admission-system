<?php
declare(strict_types=1);

/**
 * Authorization / security smoke tests against a running server (needs the curl extension).
 *
 *   php database/demo.php --count=5                      # needs at least 2 demo applicants
 *   php -S localhost:8099 router.php                      # in another terminal
 *   php tests/authz.php [http://localhost:8099]
 *
 * It temporarily sets the security key of the first two demo applicants and creates a staff admin
 * ("authz_staff"); both are reset/removed at the end. Uses the dev database from app/config/config.php.
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}
const PANEL = 'public';
require __DIR__ . '/../app/bootstrap.php';

$base = rtrim($argv[1] ?? 'http://localhost:8099', '/');
$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  [%s] %s%s\n", $ok ? 'PASS' : 'FAIL', $label, (!$ok && $detail !== '') ? "  -> $detail" : '');
}

/** Minimal browser: own cookie jar, no redirect following. @return array{code:int, body:string, location:string} */
function http(string $base, string $jar, string $method, string $path, array $post = []): array
{
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 20,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $size = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $headers = substr($raw, 0, $size);
    return [
        'code' => $code, 'body' => substr($raw, $size), 'headers' => $headers,
        'location' => preg_match('/^Location:\s*(.+)$/mi', $headers, $m) ? trim($m[1]) : '',
    ];
}

function csrf_from(string $html): string
{
    return preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : '';
}

function login(string $base, string $jar, string $path, array $fields): array
{
    $token = csrf_from(http($base, $jar, 'GET', $path)['body']);
    return http($base, $jar, 'POST', $path, $fields + ['_csrf' => $token]);
}

$tmp = sys_get_temp_dir() . '/authz_' . bin2hex(random_bytes(4));
$jar = static fn(string $n): string => $tmp . '_' . $n . '.jar';

// ---- fixtures
$apps = db_all('SELECT id, application_no, ssc_year, ssc_roll, security_key_hash, photo_path FROM applications
                 WHERE mobile_no LIKE ? AND deleted_at IS NULL ORDER BY id LIMIT 2', ['01700000%']);
if (count($apps) < 2) {
    fwrite(STDERR, "Need 2 demo applicants: php database/demo.php --count=5\n");
    exit(2);
}
[$A, $B] = $apps;
$key = 'TESTKEY7';
foreach ($apps as $a) {
    db_query('UPDATE applications SET security_key_hash = ? WHERE id = ?', [password_hash($key, PASSWORD_DEFAULT), $a['id']]);
}
db_query('DELETE FROM admins WHERE username = ?', ['authz_staff']);
db_query("INSERT INTO admins (username, full_name, email, role, password_hash) VALUES ('authz_staff', 'Authz Staff', 'authz@example.invalid', 'staff', ?)",
    [password_hash('StaffPass#123', PASSWORD_DEFAULT)]);
db_query("DELETE FROM login_attempts WHERE identifier IN ('authz_staff', ?, ?, 'nobody')", [$A['ssc_year'] . ':' . $A['ssc_roll'], $B['ssc_year'] . ':' . $B['ssc_roll']]);

try {
    echo "Anonymous visitor\n";
    foreach (['student/index.php', 'student/edit.php', 'student/file.php?type=photo', 'student/print-form.php', 'student/print-receipt.php'] as $p) {
        $r = http($base, $jar('anon'), 'GET', '/' . $p);
        check("/$p redirects to student login", $r['code'] === 302 && str_contains($r['location'], 'student/login.php'), "{$r['code']} {$r['location']}");
    }
    foreach (['index.php', 'applications.php', 'application.php?id=' . $A['id'], 'file.php?id=' . $A['id'] . '&type=photo', 'export.php', 'report.php',
              'print-form.php?id=' . $A['id'], 'settings.php', 'admins.php', 'master.php', 'sessions.php', 'activity.php', 'password.php'] as $p) {
        $r = http($base, $jar('anon'), 'GET', '/admin/' . $p);
        check("/admin/$p redirects to admin login", $r['code'] === 302 && str_contains($r['location'], 'admin/login.php'), "{$r['code']} {$r['location']}");
    }
    foreach (['/storage/uploads/' . $A['photo_path'], '/storage/logs/php-error.log', '/app/config/config.php', '/app/bootstrap.php',
              '/database/schema.sql', '/database/install.php', '/tests/authz.php', '/.git/config', '/.gitignore', '/README.md',
              '/router.php', '/LocalValetDriver.php', '/src/input.css', '/applications-2026-01-01.csv', '/assets/../app/config/config.php'] as $p) {
        $r = http($base, $jar('anon'), 'GET', $p);
        check("$p is not reachable", $r['code'] === 404, (string)$r['code']);
    }
    echo "Security headers\n";
    $r = http($base, $jar('fresh'), 'GET', '/student/login.php');
    check('X-Powered-By is hidden', stripos($r['headers'], 'X-Powered-By') === false);
    foreach (['Content-Security-Policy', 'X-Frame-Options: DENY', 'X-Content-Type-Options: nosniff', 'Referrer-Policy'] as $h) {
        check("header $h", stripos($r['headers'], $h) !== false);
    }
    check('session cookie HttpOnly + SameSite', (bool)preg_match('/Set-Cookie: FPI_STU=[^;]+;.*HttpOnly/si', $r['headers']) && stripos($r['headers'], 'SameSite=Lax') !== false);

    echo "CSRF\n";
    $r = http($base, $jar('csrf'), 'POST', '/student/login.php', ['ssc_year' => $A['ssc_year'], 'ssc_roll' => $A['ssc_roll'], 'security_key' => $key]);
    check('student login POST without token -> 419', $r['code'] === 419, (string)$r['code']);
    $r = http($base, $jar('csrf'), 'POST', '/admin/login.php', ['username' => 'authz_staff', 'password' => 'StaffPass#123']);
    check('admin login POST without token -> 419', $r['code'] === 419, (string)$r['code']);

    echo "Student A\n";
    $ja = $jar('a');
    $r = login($base, $ja, '/student/login.php', ['ssc_year' => $A['ssc_year'], 'ssc_roll' => $A['ssc_roll'], 'security_key' => $key]);
    check('A can log in', $r['code'] === 302 && !str_contains($r['location'], 'login.php'), "{$r['code']} {$r['location']}");
    $dash = http($base, $ja, 'GET', '/student/index.php');
    check('dashboard shows A\'s application no', str_contains($dash['body'], $A['application_no']));
    check('dashboard does not show B\'s application no', !str_contains($dash['body'], $B['application_no']));
    $own = http($base, $ja, 'GET', '/student/file.php?type=photo');
    check('A can fetch own photo', $own['code'] === 200 && str_starts_with($own['headers'], 'HTTP') && stripos($own['headers'], 'image/') !== false);
    $try = http($base, $ja, 'GET', '/student/file.php?type=photo&id=' . $B['id'] . '&application_id=' . $B['id']);
    check('?id= of B is ignored (still A\'s file)', $try['body'] === $own['body']);
    $pf = http($base, $ja, 'GET', '/student/print-form.php?id=' . $B['id'] . '&application_id=' . $B['id']);
    check('print-form with B\'s id still shows only A', str_contains($pf['body'], $A['application_no']) && !str_contains($pf['body'], $B['application_no']));
    foreach (['index.php', 'applications.php', 'file.php?id=' . $B['id'], 'print-form.php?id=' . $B['id']] as $p) {
        $r = http($base, $ja, 'GET', '/admin/' . $p);
        check("student session cannot open /admin/$p", $r['code'] === 302 && str_contains($r['location'], 'admin/login.php'), "{$r['code']}");
    }
    $r = http($base, $ja, 'GET', '/student/file.php?type=../../config');
    check('file type is whitelisted', $r['code'] === 404, (string)$r['code']);
    $out = http($base, $ja, 'POST', '/student/logout.php', ['_csrf' => csrf_from($dash['body'])]);
    $after = http($base, $ja, 'GET', '/student/index.php');
    check('after logout dashboard needs login', $after['code'] === 302);

    echo "Login lockout\n";
    $jl = $jar('lock');
    for ($i = 0; $i < 5; $i++) {
        login($base, $jl, '/student/login.php', ['ssc_year' => $B['ssc_year'], 'ssc_roll' => $B['ssc_roll'], 'security_key' => 'WRONG' . $i . 'XX']);
    }
    $r = login($base, $jl, '/student/login.php', ['ssc_year' => $B['ssc_year'], 'ssc_roll' => $B['ssc_roll'], 'security_key' => $key]);
    check('correct key is refused while locked', $r['code'] !== 302 || str_contains($r['location'], 'login.php'), "{$r['code']} {$r['location']}");
    db_query('DELETE FROM login_attempts WHERE identifier = ?', [$B['ssc_year'] . ':' . $B['ssc_roll']]);

    echo "Staff admin (non-super)\n";
    $js = $jar('staff');
    $r = login($base, $js, '/admin/login.php', ['username' => 'authz_staff', 'password' => 'StaffPass#123']);
    check('staff can log in', $r['code'] === 302 && !str_contains($r['location'], 'login.php'), "{$r['code']} {$r['location']}");
    foreach (['index.php', 'applications.php', 'application.php?id=' . $A['id'], 'report.php'] as $p) {
        check("staff can open /admin/$p", http($base, $js, 'GET', '/admin/' . $p)['code'] === 200);
    }
    foreach (['settings.php', 'admins.php', 'master.php', 'sessions.php', 'activity.php'] as $p) {
        $r = http($base, $js, 'GET', '/admin/' . $p);
        check("staff gets 403 on /admin/$p", $r['code'] === 403, (string)$r['code']);
    }
    $r = http($base, $js, 'POST', '/admin/application.php?id=' . $A['id'], ['status' => 'approved']);
    check('staff POST without CSRF token -> 419', $r['code'] === 419, (string)$r['code']);

    echo "Student session on student pages with deleted/changed key\n";
    $jd = $jar('d');
    login($base, $jd, '/student/login.php', ['ssc_year' => $A['ssc_year'], 'ssc_roll' => $A['ssc_roll'], 'security_key' => $key]);
    db_query('UPDATE applications SET security_key_hash = ? WHERE id = ?', [password_hash('NEWKEY99', PASSWORD_DEFAULT), $A['id']]);
    $r = http($base, $jd, 'GET', '/student/index.php');
    check('regenerated key invalidates the old session', $r['code'] === 302);
} finally {
    foreach ($apps as $a) {
        db_query('UPDATE applications SET security_key_hash = ? WHERE id = ?', [$a['security_key_hash'], $a['id']]);
    }
    db_query("DELETE FROM login_attempts WHERE identifier IN ('authz_staff', ?, ?)", [$A['ssc_year'] . ':' . $A['ssc_roll'], $B['ssc_year'] . ':' . $B['ssc_roll']]);
    db_query('DELETE FROM activity_logs WHERE admin_id IN (SELECT id FROM admins WHERE username = ?)', ['authz_staff']);
    db_query('DELETE FROM admins WHERE username = ?', ['authz_staff']);
    foreach (glob($tmp . '_*.jar') ?: [] as $f) {
        @unlink($f);
    }
}

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail > 0 ? 1 : 0);
