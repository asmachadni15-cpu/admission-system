<?php
declare(strict_types=1);

/**
 * Migration 003: payment is now only the bank receipt uploaded with the application.
 * Makes payments.transaction_id / paid_on optional and creates the missing payment record for unpaid
 * applications that already have a receipt upload. Idempotent.
 *   php database/migrations/003_bank_receipt_payment.php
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

$pdo->exec('ALTER TABLE payments MODIFY transaction_id VARCHAR(60) NULL, MODIFY paid_on DATE NULL');
echo "transaction_id and paid_on are optional\n";

$pdo->beginTransaction();
$created = $pdo->exec(
    "INSERT INTO payments (application_id, method, amount, proof_path)
     SELECT a.id, 'bank', s.fee_amount, a.doc_payment_path
       FROM applications a JOIN admission_sessions s ON s.id = a.session_id
      WHERE a.payment_status = 'unpaid' AND a.doc_payment_path <> ''
        AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.application_id = a.id)"
);
$pdo->exec(
    "UPDATE applications a JOIN payments p ON p.application_id = a.id AND p.status = 'submitted'
        SET a.payment_status = 'submitted' WHERE a.payment_status = 'unpaid'"
);
$pdo->commit();
echo "created $created payment record(s)\n";
