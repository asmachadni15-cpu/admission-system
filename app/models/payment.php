<?php
declare(strict_types=1);

/**
 * Payments and receipts. The only method is a bank deposit: the applicant uploads the bank receipt on the
 * admission form (see create_application()), and an admin verifies it.
 */

/** Most recently touched payment of an application, or null. */
function payment_latest(int $applicationId): ?array
{
    return db_row(
        'SELECT * FROM payments WHERE application_id = ? ORDER BY updated_at DESC, id DESC LIMIT 1',
        [$applicationId]
    );
}

/** Receipt of a verified payment, or null. */
function receipt_for_application(int $applicationId): ?array
{
    return db_row(
        "SELECT r.*, p.method, p.transaction_id, p.paid_on, a.full_name AS collected_by
           FROM receipts r
           JOIN payments p ON p.id = r.payment_id
           LEFT JOIN admins a ON a.id = r.issued_by
          WHERE r.application_id = ? AND p.status = 'verified' ORDER BY r.id DESC LIMIT 1",
        [$applicationId]
    );
}

/* ======================================================================
 * Admin: verify / reject
 * ==================================================================== */

/** All payment records of an application with receipt number and reviewer, newest first. */
function payments_for_application(int $applicationId): array
{
    return db_all(
        'SELECT p.*, r.receipt_no, a.full_name AS reviewer
           FROM payments p
           LEFT JOIN receipts r ON r.payment_id = p.id
           LEFT JOIN admins a ON a.id = p.verified_by
          WHERE p.application_id = ?
          ORDER BY p.updated_at DESC, p.id DESC',
        [$applicationId]
    );
}

/**
 * Verify or reject a payment. Verifying issues the money receipt; rejecting puts the application back to
 * "unpaid" (the note is shown to the student). A rejected payment can still be verified later, e.g. after
 * the student brings the bank receipt to the office.
 * @return bool false when the payment cannot (or can no longer) be reviewed this way
 */
function review_payment(int $applicationId, int $paymentId, bool $verify, string $note, int $adminId): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Lock the application first so two reviews cannot both issue a receipt.
        $app = db_row(
            'SELECT a.id, a.payment_status, x.session_year FROM applications a JOIN admission_sessions x ON x.id = a.session_id
              WHERE a.id = ? AND a.deleted_at IS NULL FOR UPDATE',
            [$applicationId]
        );
        $payment = db_row(
            'SELECT id, amount, status FROM payments WHERE id = ? AND application_id = ? FOR UPDATE',
            [$paymentId, $applicationId]
        );
        $allowed = $verify ? ['submitted', 'rejected'] : ['submitted'];
        if (!$app || !$payment || $app['payment_status'] === 'verified' || !in_array($payment['status'], $allowed, true)) {
            $pdo->rollBack();
            return false;
        }
        db_query(
            'UPDATE payments SET status = ?, note = ?, verified_by = ?, verified_at = NOW() WHERE id = ?',
            [$verify ? 'verified' : 'rejected', $note !== '' ? $note : null, $adminId, $paymentId]
        );
        db_query('UPDATE applications SET payment_status = ? WHERE id = ?', [$verify ? 'verified' : 'unpaid', $applicationId]);

        $details = 'payment #' . $paymentId;
        if ($verify) {
            // Number is derived from the row id, so insert with a unique placeholder first.
            db_query(
                'INSERT INTO receipts (receipt_no, payment_id, application_id, amount, issued_by) VALUES (?, ?, ?, ?, ?)',
                [bin2hex(random_bytes(12)), $paymentId, $applicationId, $payment['amount'], $adminId]
            );
            $receiptId = (int)$pdo->lastInsertId();
            $no = sprintf('RCPT-%d-%06d', (int)$app['session_year'], $receiptId);
            db_query('UPDATE receipts SET receipt_no = ? WHERE id = ?', [$no, $receiptId]);
            $details .= ', ' . $no;
        }
        log_activity($verify ? 'payment.verified' : 'payment.rejected', 'application', $applicationId, $details);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return true;
}
