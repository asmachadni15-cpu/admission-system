<?php
declare(strict_types=1);

/** Queries on existing applications: detail, history, student self-edit, admin list and actions. */

/** Fields a student may change while the application is still pending. */
const STUDENT_EDIT_FIELDS = ['mobile_no', 'email', 'present_address', 'permanent_address'];
/** Additionally editable while the admission window is open. */
const STUDENT_EDIT_CHOICE_FIELDS = ['department_id', 'shift_id'];

const APPLICATION_STATUSES = ['pending', 'under_review', 'approved', 'rejected', 'waitlisted'];
const PAYMENT_STATUSES = ['unpaid', 'submitted', 'verified'];
const APPLICATIONS_PER_PAGE = 20;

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
        'SELECT h.from_status, h.to_status, h.remark, h.created_at, a.full_name AS admin_name
           FROM application_status_history h LEFT JOIN admins a ON a.id = h.admin_id
          WHERE h.application_id = ? ORDER BY h.created_at DESC, h.id DESC',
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

/* ======================================================================
 * Admin: list, statistics, actions
 * ==================================================================== */

/** Sanitised list filters from a query string. Invalid values are dropped (empty string). */
function application_filters(array $query): array
{
    $get = static fn(string $k): string => is_string($query[$k] ?? null) ? trim($query[$k]) : '';
    $date = static function (string $v): string {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d !== false && $d->format('Y-m-d') === $v ? $v : '';
    };
    $id = static fn(string $v): string => ctype_digit($v) ? $v : '';

    return [
        'q'              => mb_substr(en_digits($get('q')), 0, 100),
        'ssc_year'       => $id(en_digits($get('ssc_year'))),
        'department_id'  => $id($get('department_id')),
        'shift_id'       => $id($get('shift_id')),
        'status'         => in_array($get('status'), APPLICATION_STATUSES, true) ? $get('status') : '',
        'payment_status' => in_array($get('payment_status'), PAYMENT_STATUSES, true) ? $get('payment_status') : '',
        'from'           => $date($get('from')),
        'to'             => $date($get('to')),
    ];
}

/** @return array{0: string, 1: array} [WHERE clause, parameters] — values are always bound. */
function application_where(array $f): array
{
    $where = ['a.deleted_at IS NULL'];
    $params = [];
    if ($f['q'] !== '') {
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $where[] = '(a.name_en LIKE ? OR a.name_bn LIKE ? OR a.application_no LIKE ? OR a.ssc_roll LIKE ? OR a.mobile_no LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    foreach (['ssc_year', 'department_id', 'shift_id', 'status', 'payment_status'] as $col) {   // fixed column names
        if ($f[$col] !== '') {
            $where[] = "a.$col = ?";
            $params[] = $f[$col];
        }
    }
    if ($f['from'] !== '') {
        $where[] = 'a.created_at >= ?';
        $params[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        $where[] = 'a.created_at <= ?';
        $params[] = $f['to'] . ' 23:59:59';
    }
    return [implode(' AND ', $where), $params];
}

/** @return array{rows: array, total: int, page: int, pages: int} newest first */
function application_search(array $filters, int $page = 1, int $perPage = APPLICATIONS_PER_PAGE): array
{
    [$where, $params] = application_where($filters);
    $total = (int)db_value("SELECT COUNT(*) FROM applications a WHERE $where", $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    // LIMIT/OFFSET are server-computed integers (they cannot be bound with native prepares).
    $rows = db_all(
        "SELECT a.id, a.application_no, a.name_en, a.name_bn, a.ssc_year, a.ssc_roll, a.mobile_no,
                a.status, a.payment_status, a.created_at, d.name_en AS department_en, s.name_en AS shift_en
           FROM applications a
           JOIN departments d ON d.id = a.department_id
           JOIN shifts s ON s.id = a.shift_id
          WHERE $where
          ORDER BY a.id DESC
          LIMIT " . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
        $params
    );
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

/** Totals for the dashboard. */
function application_stats(): array
{
    $status  = array_fill_keys(APPLICATION_STATUSES, 0);
    $payment = array_fill_keys(PAYMENT_STATUSES, 0);
    foreach (db_all('SELECT status, payment_status, COUNT(*) AS n FROM applications WHERE deleted_at IS NULL GROUP BY status, payment_status') as $r) {
        $status[$r['status']] += (int)$r['n'];
        $payment[$r['payment_status']] += (int)$r['n'];
    }
    $matrix = [];   // [department_id][shift_id] => count
    foreach (db_all('SELECT department_id, shift_id, COUNT(*) AS n FROM applications WHERE deleted_at IS NULL GROUP BY department_id, shift_id') as $r) {
        $matrix[(int)$r['department_id']][(int)$r['shift_id']] = (int)$r['n'];
    }
    return ['total' => array_sum($status), 'status' => $status, 'payment' => $payment, 'matrix' => $matrix];
}

/**
 * Change status and/or add a remark. The remark is visible to the student.
 * @param string $expected status the admin was looking at; protects against overwriting someone else's change
 * @return string 'ok' | 'stale' | 'nothing'
 */
function change_application_status(int $id, string $expected, string $status, string $remark, int $adminId): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $current = db_row('SELECT status FROM applications WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id]);
        $result = 'ok';
        if (!$current || $current['status'] !== $expected) {
            $result = 'stale';
        } elseif ($status === $expected && $remark === '') {
            $result = 'nothing';
        }
        if ($result !== 'ok') {
            $pdo->rollBack();
            return $result;
        }
        $remarkValue = $remark !== '' ? $remark : null;
        db_query('UPDATE applications SET status = ?, admin_remark = ? WHERE id = ?', [$status, $remarkValue, $id]);
        db_query(
            'INSERT INTO application_status_history (application_id, from_status, to_status, remark, admin_id) VALUES (?, ?, ?, ?, ?)',
            [$id, $expected, $status, $remarkValue, $adminId]
        );
        log_activity('application.status', 'application', $id, $expected . ' -> ' . $status);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return 'ok';
}

/** Issue a new security key (the old one stops working). Returns the plain key to show once, or null. */
function regenerate_security_key(int $id): ?string
{
    $app = db_row('SELECT ssc_year, ssc_roll FROM applications WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$app) {
        return null;
    }
    $key = generate_security_key();
    db_query(
        'UPDATE applications SET security_key_hash = ?, key_issued_at = NOW() WHERE id = ?',
        [password_hash($key, PASSWORD_DEFAULT), $id]
    );
    // A student locked out by wrong attempts with the old key can sign in right away.
    login_succeeded('student', $app['ssc_year'] . ':' . $app['ssc_roll']);
    log_activity('application.key_regenerated', 'application', $id);
    return $key;
}

/* ---------- CSV export ---------- */

/** All applications matching the list filters, with every column staff need in a spreadsheet. */
function application_export(array $filters): array
{
    [$where, $params] = application_where($filters);
    return db_all(
        "SELECT a.application_no, x.title AS session, a.name_en, a.name_bn, a.father_name_en, a.father_name_bn,
                a.mother_name_en, a.mother_name_bn, a.date_of_birth, a.gender, a.mobile_no, a.email,
                a.present_address, a.permanent_address, a.ssc_roll, a.ssc_year, b.name_en AS board, a.ssc_reg_no,
                a.ssc_group, a.ssc_gpa, d.name_en AS department, s.name_en AS shift, a.status, a.payment_status,
                (SELECT p.transaction_id FROM payments p WHERE p.application_id = a.id ORDER BY p.updated_at DESC, p.id DESC LIMIT 1) AS transaction_id,
                (SELECT r.receipt_no FROM receipts r WHERE r.application_id = a.id ORDER BY r.id DESC LIMIT 1) AS receipt_no,
                a.created_at
           FROM applications a
           JOIN departments d ON d.id = a.department_id
           JOIN shifts s ON s.id = a.shift_id
           JOIN boards b ON b.id = a.ssc_board_id
           JOIN admission_sessions x ON x.id = a.session_id
          WHERE $where
          ORDER BY a.id",
        $params
    );
}

/** Make one CSV cell safe to open in a spreadsheet. */
function csv_cell(mixed $value): string
{
    $v = (string)$value;
    // Digit strings with a leading zero (mobile, roll) would lose it in Excel.
    if (preg_match('/^0\d+$/', $v)) {
        return '="' . $v . '"';
    }
    // Neutralise formula injection from applicant-supplied text.
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}
