<?php
declare(strict_types=1);

/** Queries on an existing application (dashboard, status history, student self-edit). */

/** Fields a student may change while the application is still pending. */
const STUDENT_EDIT_FIELDS = ['mobile_no', 'email', 'present_address', 'permanent_address'];
/** Additionally editable while the admission window is open. */
const STUDENT_EDIT_CHOICE_FIELDS = ['department_id', 'shift_id'];

/** One application with the names of its department, shift, board and session. */
function application_detail(int $id): ?array
{
    $row = db_row(
        'SELECT a.*, d.name_bn AS department_bn, d.name_en AS department_en,
                s.name_bn AS shift_bn, s.name_en AS shift_en,
                b.name_bn AS board_bn, b.name_en AS board_en,
                x.title AS session_title, x.fee_amount
           FROM applications a
           JOIN departments d ON d.id = a.department_id
           JOIN shifts s ON s.id = a.shift_id
           JOIN boards b ON b.id = a.ssc_board_id
           JOIN admission_sessions x ON x.id = a.session_id
          WHERE a.id = ? AND a.deleted_at IS NULL',
        [$id]
    );
    if ($row) {
        unset($row['security_key_hash']);
    }
    return $row;
}

/** Status changes, newest first. */
function application_history(int $id): array
{
    return db_all(
        'SELECT to_status, remark, created_at FROM application_status_history
          WHERE application_id = ? ORDER BY created_at DESC, id DESC',
        [$id]
    );
}

function student_can_edit(array $app): bool
{
    return $app['status'] === 'pending';
}

/** Department/shift can only change while admission is open for the application's own session. */
function student_can_change_choice(array $app): bool
{
    return student_can_edit($app) && admission_open()
        && (int)active_session()['id'] === (int)$app['session_id'];
}

/**
 * @param array $lists from admission_lists()
 * @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values]
 */
function validate_student_edit(array $post, array $lists, bool $withChoice): array
{
    $rules = [
        'mobile_no'         => 'required|mobile_bd',
        'email'             => 'email|max:120',
        'present_address'   => 'required|max:255',
        'permanent_address' => 'required|max:255',
    ];
    if ($withChoice) {
        $rules += ['department_id' => 'required|numeric', 'shift_id' => 'required|numeric'];
    }
    $labels = [];
    foreach (array_keys($rules) as $f) {
        $labels[$f] = t('field.' . $f);
    }

    $v = new Validator($post, $rules, $labels);
    $errors = $v->errors();
    $clean = [];
    foreach (array_keys($rules) as $f) {
        $clean[$f] = $v->value($f);
    }
    if ($withChoice) {
        foreach (['department_id' => 'departments', 'shift_id' => 'shifts'] as $field => $list) {
            if (!isset($errors[$field]) && !array_key_exists((int)$clean[$field], $lists[$list])) {
                $errors[$field] = t('validation.in', ['label' => $labels[$field]]);
            }
        }
    }
    return [$errors, $clean];
}

/**
 * Save a student's own changes. Re-checks "still pending" under a row lock.
 * @param array<string,string> $d cleaned values from validate_student_edit()
 * @return bool false when the application can no longer be edited
 */
function update_application_by_student(int $id, array $d): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $current = db_row('SELECT * FROM applications WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id]);
        if (!$current || !student_can_edit($current)) {
            $pdo->rollBack();
            return false;
        }
        $set = [];
        $params = [];
        $changed = [];
        // Column names come from these whitelists only.
        foreach ([...STUDENT_EDIT_FIELDS, ...STUDENT_EDIT_CHOICE_FIELDS] as $field) {
            if (!array_key_exists($field, $d) || (string)$current[$field] === $d[$field]) {
                continue;
            }
            $set[] = $field . ' = ?';
            $params[] = ($field === 'email' && $d[$field] === '') ? null : $d[$field];
            $changed[] = $field;
        }
        if ($set) {
            $params[] = $id;
            db_query('UPDATE applications SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
            log_activity('student.update', 'application', $id, implode(', ', $changed));
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return true;
}
