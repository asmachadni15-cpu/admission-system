<?php
declare(strict_types=1);

/** Admin accounts. */

const ADMIN_PASSWORD_MIN = 10;
const ADMIN_PASSWORD_MAX = 72;   // bcrypt ignores anything beyond 72 bytes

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
