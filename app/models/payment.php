<?php
declare(strict_types=1);

/**
 * Admission fee. The applicant deposits it in the bank and uploads the bank receipt on the admission form.
 * The fee is recorded on the application at that moment (applications.fee_paid); an admin then verifies the
 * receipt image, which issues the money receipt. Rejected payments are not counted as collected.
 */

/** Money receipt data of a verified application, or null. */
function receipt_for_application(int $applicationId): ?array
{
    return db_row(
        "SELECT a.receipt_no, a.fee_paid AS amount, a.created_at AS paid_on, a.verified_at AS issued_at,
                x.full_name AS collected_by
           FROM applications a LEFT JOIN admins x ON x.id = a.verified_by
          WHERE a.id = ? AND a.deleted_at IS NULL AND a.payment_status = 'verified'",
        [$applicationId]
    );
}

/** Name of the admin who verified or rejected the payment, or null. */
function payment_reviewer(int|string|null $adminId): ?string
{
    return $adminId === null ? null : db_value('SELECT full_name FROM admins WHERE id = ?', [(int)$adminId]);
}

/**
 * Verify or reject the payment of an application. Verifying issues the money receipt number; a rejection note is
 * shown to the student. A rejected payment can still be verified later, e.g. after a visit to the office.
 * @return bool false when the payment cannot (or can no longer) be reviewed this way
 */
function review_payment(int $applicationId, bool $verify, string $note, int $adminId): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Lock the row so two reviews cannot both succeed.
        $app = db_row(
            'SELECT a.payment_status, x.session_year FROM applications a JOIN admission_sessions x ON x.id = a.session_id
              WHERE a.id = ? AND a.deleted_at IS NULL FOR UPDATE',
            [$applicationId]
        );
        $allowed = $verify ? ['submitted', 'rejected'] : ['submitted'];
        if (!$app || !in_array($app['payment_status'], $allowed, true)) {
            $pdo->rollBack();
            return false;
        }
        // Seven digits, so a new number never repeats one of the older six-digit receipts.
        $receiptNo = $verify ? sprintf('RCPT-%d-%07d', (int)$app['session_year'], $applicationId) : null;
        db_query(
            'UPDATE applications SET payment_status = ?, payment_note = ?, verified_by = ?, verified_at = NOW(), receipt_no = ?
              WHERE id = ?',
            [$verify ? 'verified' : 'rejected', $note !== '' ? $note : null, $adminId, $receiptNo, $applicationId]
        );
        log_activity($verify ? 'payment.verified' : 'payment.rejected', 'application', $applicationId, (string)$receiptNo);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return true;
}

/* ======================================================================
 * Financial report. $from and $to are inclusive dates (Y-m-d); money counts on the day it was submitted.
 * ==================================================================== */

/** Shared columns and period condition of the collection queries. */
const COLLECTION_SUMS = "COUNT(*) AS n, COALESCE(SUM(fee_paid), 0) AS total,
    COALESCE(SUM(CASE WHEN payment_status = 'verified' THEN fee_paid ELSE 0 END), 0) AS verified,
    COALESCE(SUM(CASE WHEN payment_status = 'submitted' THEN fee_paid ELSE 0 END), 0) AS pending";
const COLLECTION_WHERE = "payment_status <> 'rejected' AND created_at >= ? AND created_at < ?";

/** @return array{0: string, 1: string} bound values for COLLECTION_WHERE */
function collection_range(string $from, string $to): array
{
    return [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'];
}

/** @return array{n: int, total: string, verified: string, pending: string} */
function collection_total(string $from, string $to): array
{
    return db_row(
        'SELECT ' . COLLECTION_SUMS . ' FROM applications WHERE ' . COLLECTION_WHERE,
        collection_range($from, $to)
    );
}

/** One row per day that had collections (day, n, total, verified, pending), newest first. */
function collection_by_day(string $from, string $to): array
{
    return db_all(
        'SELECT DATE(created_at) AS day, ' . COLLECTION_SUMS . ' FROM applications
          WHERE ' . COLLECTION_WHERE . ' GROUP BY DATE(created_at) ORDER BY day DESC',
        collection_range($from, $to)
    );
}

/** Every counted payment in the period, oldest first. */
function collection_payments(string $from, string $to): array
{
    return db_all(
        "SELECT a.id, a.application_no, a.name_en, a.ssc_roll, a.ssc_year, a.fee_paid, a.payment_status, a.receipt_no,
                a.created_at, d.name_en AS department_en
           FROM applications a JOIN departments d ON d.id = a.department_id
          WHERE a.payment_status <> 'rejected' AND a.created_at >= ? AND a.created_at < ?
          ORDER BY a.created_at, a.id",
        collection_range($from, $to)
    );
}
