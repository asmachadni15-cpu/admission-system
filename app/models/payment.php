<?php
declare(strict_types=1);

/** Payments and receipts. Payment is manual: the student submits a transaction ID, an admin verifies it. */

const PAYMENT_METHODS = ['bkash', 'nagad', 'rocket', 'bank'];

/** The transaction ID is already used by another submission. */
final class DuplicateTransactionException extends RuntimeException
{
}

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

/** A new submission is accepted only while unpaid (includes after a rejected payment). */
function payment_can_submit(array $app): bool
{
    return $app['payment_status'] === 'unpaid' && $app['status'] !== 'rejected';
}

/** @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values] */
function validate_payment(array $post): array
{
    $labels = [];
    foreach (['method', 'transaction_id', 'sender_number', 'paid_on'] as $f) {
        $labels[$f] = t('field.' . $f);
    }
    $txn = is_string($post['transaction_id'] ?? null) ? $post['transaction_id'] : '';
    $post['transaction_id'] = strtoupper(en_digits(trim($txn)));

    // Mobile banking needs the sender's number; for a bank deposit it is optional.
    $mobile = ($post['method'] ?? '') !== 'bank';
    $v = new Validator($post, [
        'method'         => 'required|in:' . implode(',', PAYMENT_METHODS),
        'transaction_id' => 'required|min:4|max:60',
        'sender_number'  => ($mobile ? 'required|' : '') . 'mobile_bd',
        'paid_on'        => 'required|date',
    ], $labels);

    $errors = $v->errors();
    $clean = [];
    foreach (array_keys($labels) as $f) {
        $clean[$f] = $v->value($f);
    }
    if (!isset($errors['transaction_id']) && !preg_match('#^[A-Z0-9/-]+$#', $clean['transaction_id'])) {
        $errors['transaction_id'] = t('payment.bad_txn');
    }
    // Not in the future, and not older than one year.
    if (!isset($errors['paid_on'])
        && ($clean['paid_on'] > date('Y-m-d') || $clean['paid_on'] < date('Y-m-d', strtotime('-1 year')))) {
        $errors['paid_on'] = t('validation.date', ['label' => $labels['paid_on']]);
    }
    return [$errors, $clean];
}

/**
 * Record a payment submission and mark the application "submitted". The amount is the session fee,
 * never user input. The payment-proof screenshot uploaded at admission is linked to the record.
 *
 * @param array<string,string> $d cleaned values from validate_payment()
 * @return bool false when the application does not accept a payment right now
 * @throws DuplicateTransactionException
 */
function submit_payment(int $applicationId, array $d): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Row lock: two quick submits cannot both create a payment.
        $app = db_row('SELECT * FROM applications WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$applicationId]);
        if (!$app || !payment_can_submit($app)) {
            $pdo->rollBack();
            return false;
        }
        $fee = db_value('SELECT fee_amount FROM admission_sessions WHERE id = ?', [$app['session_id']]);
        $sender = $d['sender_number'] !== '' ? $d['sender_number'] : null;

        // Re-sending the same transaction after a rejection reuses that row (method + txn is unique).
        $reused = db_query(
            "UPDATE payments SET status = 'submitted', sender_number = ?, amount = ?, paid_on = ?, proof_path = ?,
                    note = NULL, verified_by = NULL, verified_at = NULL
              WHERE application_id = ? AND method = ? AND transaction_id = ? AND status = 'rejected'",
            [$sender, $fee, $d['paid_on'], $app['doc_payment_path'], $applicationId, $d['method'], $d['transaction_id']]
        )->rowCount();

        if ($reused === 0) {
            db_query(
                'INSERT INTO payments (application_id, method, transaction_id, sender_number, amount, paid_on, proof_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$applicationId, $d['method'], $d['transaction_id'], $sender, $fee, $d['paid_on'], $app['doc_payment_path']]
            );
        }
        db_query("UPDATE applications SET payment_status = 'submitted' WHERE id = ?", [$applicationId]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (($e->errorInfo[1] ?? 0) === 1062) {
            throw new DuplicateTransactionException('duplicate', 0, $e);
        }
        throw $e;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return true;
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
 * Verify or reject a submitted payment. Verifying issues the money receipt; rejecting puts the
 * application back to "unpaid" so the student can submit again (the note is shown to the student).
 * @return bool false when the payment is not (or no longer) waiting for review
 */
function review_payment(int $applicationId, int $paymentId, bool $verify, string $note, int $adminId): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Same lock order as submit_payment(): application first.
        $app = db_row(
            'SELECT a.id, x.session_year FROM applications a JOIN admission_sessions x ON x.id = a.session_id
              WHERE a.id = ? AND a.deleted_at IS NULL FOR UPDATE',
            [$applicationId]
        );
        $payment = db_row(
            "SELECT id, amount, transaction_id FROM payments WHERE id = ? AND application_id = ? AND status = 'submitted' FOR UPDATE",
            [$paymentId, $applicationId]
        );
        if (!$app || !$payment) {
            $pdo->rollBack();
            return false;
        }
        db_query(
            'UPDATE payments SET status = ?, note = ?, verified_by = ?, verified_at = NOW() WHERE id = ?',
            [$verify ? 'verified' : 'rejected', $note !== '' ? $note : null, $adminId, $paymentId]
        );
        db_query('UPDATE applications SET payment_status = ? WHERE id = ?', [$verify ? 'verified' : 'unpaid', $applicationId]);

        $details = 'txn ' . $payment['transaction_id'];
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
