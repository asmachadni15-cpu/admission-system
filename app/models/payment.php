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
 * Financial report. $from and $to are inclusive dates (Y-m-d).
 * Only verified fees count as collected, on the day an admin verified them. Fees still to verify are listed
 * separately, by the day they were submitted. Rejected fees are not part of the report. A status of '' means
 * both (collection_by_day() does not take it: use collection_days_both()).
 * ==================================================================== */

const REPORT_STATUSES = ['verified', 'submitted'];

/** @return array{0: string, 1: string} [date column, WHERE clause] — fixed strings, safe to put into SQL */
function collection_basis(string $status, string $prefix = ''): array
{
    $column = $status === 'verified' ? 'verified_at' : 'created_at';
    $state = $status === 'verified' ? 'verified' : 'submitted';
    return [$column, "{$prefix}payment_status = '$state' AND {$prefix}$column >= ? AND {$prefix}$column < ?"];
}

/** @return array{0: string, 1: string} bound values for the WHERE clause of collection_basis() */
function collection_range(string $from, string $to): array
{
    return [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'];
}

/** @return array{n: int, total: string} */
function collection_total(string $from, string $to, string $status = 'verified'): array
{
    [, $where] = collection_basis($status);
    return db_row(
        "SELECT COUNT(*) AS n, COALESCE(SUM(fee_paid), 0) AS total FROM applications WHERE $where",
        collection_range($from, $to)
    );
}

/** One row per day (day, n, total), newest first. */
function collection_by_day(string $from, string $to, string $status = 'verified'): array
{
    [$column, $where] = collection_basis($status);
    return db_all(
        "SELECT DATE($column) AS day, COUNT(*) AS n, SUM(fee_paid) AS total FROM applications
          WHERE $where GROUP BY DATE($column) ORDER BY day DESC",
        collection_range($from, $to)
    );
}

/** One row per day with both kinds (day, vn, vt = verified count/total, pn, pt = waiting), newest first. */
function collection_days_both(string $from, string $to): array
{
    $days = [];
    foreach (['verified' => 'v', 'submitted' => 'p'] as $status => $key) {
        foreach (collection_by_day($from, $to, $status) as $r) {
            $days[$r['day']] ??= ['day' => $r['day'], 'vn' => 0, 'vt' => '0', 'pn' => 0, 'pt' => '0'];
            $days[$r['day']][$key . 'n'] = (int)$r['n'];
            $days[$r['day']][$key . 't'] = $r['total'];
        }
    }
    krsort($days);
    return array_values($days);
}

/** Every payment in the period, oldest first; `at` is the verification time (or submission time to verify). */
function collection_payments(string $from, string $to, string $status = 'verified'): array
{
    if ($status === '') {
        $rows = [...collection_payments($from, $to, 'verified'), ...collection_payments($from, $to, 'submitted')];
        usort($rows, static fn(array $x, array $y): int => [$x['at'], $x['id']] <=> [$y['at'], $y['id']]);
        return $rows;
    }
    [$column, $where] = collection_basis($status, 'a.');
    return db_all(
        "SELECT a.id, a.application_no, a.name_en, a.ssc_roll, a.ssc_year, a.fee_paid, a.receipt_no, a.payment_status, a.$column AS at,
                d.name_en AS department_en
           FROM applications a JOIN departments d ON d.id = a.department_id
          WHERE $where
          ORDER BY a.$column, a.id",
        collection_range($from, $to)
    );
}
