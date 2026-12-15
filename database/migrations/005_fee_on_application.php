<?php
declare(strict_types=1);

/**
 * Migration 005: the admission fee and its verification move onto `applications`; the `payments` and `receipts`
 * tables are dropped. Idempotent. Back up the database first.
 *   php database/migrations/005_fee_on_application.php
 *
 * Issued receipts keep their number. Old unpaid applications without a payment record become "rejected".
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
    exit("Nothing to do.\n");
}

if (!$pdo->query("SHOW COLUMNS FROM applications LIKE 'fee_paid'")->fetch()) {
    $pdo->exec(
        "ALTER TABLE applications
            MODIFY payment_status VARCHAR(10) NOT NULL DEFAULT 'submitted',
            ADD fee_paid DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER admin_remark,
            ADD payment_note VARCHAR(255) NULL AFTER payment_status,
            ADD verified_by BIGINT UNSIGNED NULL AFTER payment_note,
            ADD verified_at DATETIME NULL AFTER verified_by,
            ADD receipt_no VARCHAR(30) NULL AFTER verified_at,
            ADD UNIQUE KEY uq_applications_receipt (receipt_no),
            ADD KEY idx_applications_created (created_at),
            ADD CONSTRAINT fk_app_verifier FOREIGN KEY (verified_by) REFERENCES admins(id)"
    );
}

$pdo->beginTransaction();
$pdo->exec('UPDATE applications a JOIN admission_sessions s ON s.id = a.session_id SET a.fee_paid = s.fee_amount');
// The latest payment record of each application decides its amount and state.
$moved = $pdo->exec(
    "UPDATE applications a
       JOIN payments p ON p.id = (SELECT q.id FROM payments q WHERE q.application_id = a.id
                                   ORDER BY q.status = 'verified' DESC, q.updated_at DESC, q.id DESC LIMIT 1)
       LEFT JOIN receipts r ON r.payment_id = p.id
        SET a.fee_paid = p.amount, a.payment_status = p.status, a.payment_note = p.note,
            a.verified_by = p.verified_by, a.verified_at = p.verified_at, a.receipt_no = r.receipt_no"
);
$pdo->exec("UPDATE applications SET payment_status = 'rejected' WHERE payment_status = 'unpaid'");
$pdo->commit();

$pdo->exec("ALTER TABLE applications MODIFY payment_status ENUM('submitted','verified','rejected') NOT NULL DEFAULT 'submitted'");
$pdo->exec('DROP TABLE receipts');
$pdo->exec('DROP TABLE payments');
// Update the old default instruction line; text the admin rewrote is left alone.
$pdo->exec('SET NAMES utf8mb4');
$q = $pdo->prepare("UPDATE settings SET setting_value = REPLACE(setting_value, ?, ?) WHERE setting_key = 'admission_instructions_bn'");
$q->execute([
    'ভর্তি ফি জমা দিয়ে লেনদেন নম্বর জানান এবং ভর্তি ফরম ও মানি রিসিপ্ট ডাউনলোড করুন।',
    'ব্যাংকে ভর্তি ফি জমা দিয়ে রসিদের ছবি ভর্তি ফরমের সাথে সংযুক্ত করুন। আবেদন জমার পর লগইন করে ভর্তি ফরম ডাউনলোড করুন; পেমেন্ট যাচাই হলে মানি রিসিপ্ট পাওয়া যাবে।',
]);
echo "moved $moved payment(s) onto applications and dropped the payments and receipts tables\n";
