<?php
declare(strict_types=1);

/** Admin accounts and the activity log. */

const ADMIN_PASSWORD_MIN = 10;
const ADMIN_PASSWORD_MAX = 72;   // bcrypt ignores anything beyond 72 bytes
const ADMIN_ROLES = ['admin', 'accounts', 'admission', 'readonly'];   // see ADMIN_PERMISSIONS
const ACTIVITY_PER_PAGE = 30;

/**
 * Change the signed-in admin's own password. Wrong "current password" attempts are rate limited
 * like logins. Other open sessions of this admin stop working; the current one stays signed in.
 *
 * @return array<string,string> field => error message; empty on success
 */
function change_own_password(array $admin, string $current, string $new, string $confirm): array
{
    $username = (string)$admin['username'];
    if (login_locked('admin', $username)) {
        return ['current_password' => t('auth.locked')];
    }
    $hash = (string)db_value('SELECT password_hash FROM admins WHERE id = ?', [$admin['id']]);
    if (strlen($current) > 200 || !password_verify($current, $hash)) {
        login_failed('admin', $username);
        return ['current_password' => t('password.wrong')];
    }
    if (mb_strlen($new) < ADMIN_PASSWORD_MIN || strlen($new) > ADMIN_PASSWORD_MAX) {
        return ['new_password' => t('password.length')];
    }
    if ($new === $current) {
        return ['new_password' => t('password.same')];
    }
    if ($new !== $confirm) {
        return ['confirm_password' => t('password.mismatch')];
    }

    $newHash = password_hash($new, PASSWORD_DEFAULT);
    db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [$newHash, $admin['id']]);
    login_succeeded('admin', $username);
    session_rotate();
    $_SESSION['admin_auth'] = auth_fingerprint($newHash);
    log_activity('admin.password_changed', 'admin', (int)$admin['id']);
    return [];
}

/* ======================================================================
 * Managing other accounts (needs the 'manage' permission — pages enforce it)
 * ==================================================================== */

function admin_all(): array
{
    return db_all('SELECT id, username, full_name, email, role, is_active, last_login_at FROM admins ORDER BY username');
}

function admin_find(int $id): ?array
{
    return db_row('SELECT id, username, full_name, email, role, is_active FROM admins WHERE id = ?', [$id]);
}

/** Random password shown once to the super admin; the owner should change it after signing in. */
function generate_admin_password(int $length = 14): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

/**
 * @param bool $creating also validate the username (it cannot change later)
 * @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values]
 */
function validate_admin(array $post, bool $creating): array
{
    $rules = [
        'full_name' => 'required|max:100',
        'email'     => 'email|max:120',
        'role'      => 'required|in:' . implode(',', ADMIN_ROLES),
    ];
    if ($creating) {
        $rules = ['username' => 'required|min:3|max:50'] + $rules;
        if (is_string($post['username'] ?? null)) {
            $post['username'] = strtolower(trim($post['username']));
        }
    }
    $labels = [];
    foreach (array_keys($rules) as $f) {
        $labels[$f] = t('field.' . $f);
    }
    $v = new Validator($post, $rules, $labels);
    $errors = $v->errors();
    $clean = [];
    foreach (array_keys($rules) as $f) {
        $clean[$f] = $v->value($f);
    }
    if ($creating && !isset($errors['username'])) {
        if (!preg_match('/^[a-z0-9_.-]+$/', $clean['username'])) {
            $errors['username'] = t('admins.username_format');
        } elseif (db_value('SELECT 1 FROM admins WHERE username = ?', [$clean['username']]) !== null) {
            $errors['username'] = t('admins.username_taken');
        }
    }
    return [$errors, $clean];
}

/** @return string the generated password (show once) */
function create_admin(array $d): string
{
    $password = generate_admin_password();
    db_query(
        'INSERT INTO admins (username, full_name, email, role, password_hash) VALUES (?, ?, ?, ?, ?)',
        [$d['username'], $d['full_name'], $d['email'] !== '' ? $d['email'] : null, $d['role'], password_hash($password, PASSWORD_DEFAULT)]
    );
    log_activity('admin.created', 'admin', (int)db()->lastInsertId(), $d['username'] . ' (' . $d['role'] . ')');
    return $password;
}

/**
 * Update another account (or your own name/email). Your own role and active flag cannot change, and
 * the actor must still be an active admin at the moment of writing — so at least one always remains.
 * @return bool false when not allowed
 */
function update_admin(int $id, array $d, bool $active, int $actorId): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $supers = array_map('intval', array_column(
            db_all("SELECT id FROM admins WHERE role = 'admin' AND is_active = 1 FOR UPDATE"),
            'id'
        ));
        $target = admin_find($id);
        $self = $id === $actorId;
        if (!$target || !in_array($actorId, $supers, true) || ($self && ($d['role'] !== 'admin' || !$active))) {
            $pdo->rollBack();
            return false;
        }
        db_query(
            'UPDATE admins SET full_name = ?, email = ?, role = ?, is_active = ? WHERE id = ?',
            [$d['full_name'], $d['email'] !== '' ? $d['email'] : null, $d['role'], (int)$active, $id]
        );
        log_activity('admin.updated', 'admin', $id, $target['username'] . ' (' . $d['role'] . ($active ? '' : ', disabled') . ')');
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return true;
}

/** New random password for someone else: ends their sessions and clears a login lockout. */
function reset_admin_password(int $id, int $actorId): ?string
{
    $target = admin_find($id);
    if (!$target || $id === $actorId) {   // own password: use "Change password"
        return null;
    }
    $password = generate_admin_password();
    db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    login_succeeded('admin', $target['username']);
    log_activity('admin.password_reset', 'admin', $id, $target['username']);
    return $password;
}

/* ---------- Activity log ---------- */

/**
 * @param string $who '' = everyone, 'student' = student actions, or an admin id
 * @return array{rows: array, total: int, page: int, pages: int} newest first
 */
function activity_search(string $who, string $action, int $page = 1): array
{
    $where = ['1 = 1'];
    $params = [];
    if ($who === 'student') {
        $where[] = 'l.admin_id IS NULL';
    } elseif (ctype_digit($who)) {
        $where[] = 'l.admin_id = ?';
        $params[] = (int)$who;
    }
    if ($action !== '') {
        $where[] = 'l.action = ?';
        $params[] = $action;
    }
    $sql = implode(' AND ', $where);
    $total = (int)db_value("SELECT COUNT(*) FROM activity_logs l WHERE $sql", $params);
    $pages = max(1, (int)ceil($total / ACTIVITY_PER_PAGE));
    $page = min(max(1, $page), $pages);
    $rows = db_all(
        "SELECT l.*, a.username, p.application_no
           FROM activity_logs l
           LEFT JOIN admins a ON a.id = l.admin_id
           LEFT JOIN applications p ON l.entity = 'application' AND p.id = l.entity_id
          WHERE $sql
          ORDER BY l.id DESC
          LIMIT " . ACTIVITY_PER_PAGE . ' OFFSET ' . (($page - 1) * ACTIVITY_PER_PAGE),
        $params
    );
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}
