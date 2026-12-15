<?php
declare(strict_types=1);

/**
 * Migration 006: admin roles become admin / accounts / admission / readonly.
 * `super_admin` becomes `admin`; `staff` (who could do everything on applications) becomes `admission`. Idempotent.
 *   php database/migrations/006_admin_roles.php
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}
$cfg = (require __DIR__ . '/../../app/config/config.php')['db'];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['name'], $cfg['charset']),
    $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$type = (string)$pdo->query("SHOW COLUMNS FROM admins LIKE 'role'")->fetch(PDO::FETCH_ASSOC)['Type'];
if (!str_contains($type, 'super_admin')) {
    exit("Nothing to do.\n");
}
$pdo->exec("ALTER TABLE admins MODIFY role VARCHAR(20) NOT NULL DEFAULT 'readonly'");
$admins = $pdo->exec("UPDATE admins SET role = 'admin' WHERE role = 'super_admin'");
$staff  = $pdo->exec("UPDATE admins SET role = 'admission' WHERE role = 'staff'");
$pdo->exec("ALTER TABLE admins MODIFY role ENUM('admin','accounts','admission','readonly') NOT NULL DEFAULT 'readonly'");
echo "$admins super admin(s) -> admin, $staff staff -> admission\n";
