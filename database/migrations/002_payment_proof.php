<?php
declare(strict_types=1);

/**
 * Migration 002: add `payments.proof_path` (payment-proof screenshot linked to the payment). Idempotent.
 *   php database/migrations/002_payment_proof.php
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}
$cfg = (require __DIR__ . '/../../app/config/config.php')['db'];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['name'], $cfg['charset']),
    $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if (!$pdo->query("SHOW TABLES LIKE 'payments'")->fetch()) {
    exit("Not needed: the payments table was removed by migration 005.\n");
}

$q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
$q->execute(['payments', 'proof_path']);
if ((int)$q->fetchColumn() === 0) {
    $pdo->exec('ALTER TABLE payments ADD COLUMN proof_path VARCHAR(255) NULL AFTER paid_on');
    echo "added proof_path\n";
} else {
    echo "proof_path already exists\n";
}
