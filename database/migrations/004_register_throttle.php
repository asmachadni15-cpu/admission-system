<?php
declare(strict_types=1);

/**
 * Migration 004: login_attempts.scope also accepts 'register' (public admission form throttle). Idempotent.
 *   php database/migrations/004_register_throttle.php
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}
$cfg = (require __DIR__ . '/../../app/config/config.php')['db'];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['name'], $cfg['charset']),
    $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec("ALTER TABLE login_attempts MODIFY scope ENUM('student','admin','register') NOT NULL");
echo "login_attempts.scope now includes 'register'\n";
