<?php
declare(strict_types=1);

/**
 * Migration 001: add document upload columns to `applications` (idempotent).
 *   php database/migrations/001_application_documents.php
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}
$cfg = (require __DIR__ . '/../../app/config/config.php')['db'];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['name'], $cfg['charset']),
    $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$cols = [
    'doc_confirmation_path' => 'photo_path',
    'doc_transcript_path'   => 'doc_confirmation_path',
    'doc_payment_path'      => 'doc_transcript_path',
];
foreach ($cols as $col => $after) {
    $q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $q->execute(['applications', $col]);
    if ((int)$q->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE applications ADD COLUMN `$col` VARCHAR(255) NULL AFTER `$after`");
        echo "added $col\n";
    } else {
        echo "$col already exists\n";
    }
}
