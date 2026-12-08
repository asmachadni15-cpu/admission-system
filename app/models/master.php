<?php
declare(strict_types=1);

/** Master data: departments / shifts / boards, admission sessions and site settings. */

/** Table => [editable columns, maximum name length]. Table and column names only ever come from here. */
const MASTER_TYPES = [
    'departments' => ['fields' => ['code', 'name_en', 'name_bn', 'seats', 'sort_order'], 'max' => 120],
    'shifts'      => ['fields' => ['name_en', 'name_bn', 'sort_order'], 'max' => 60],
    'boards'      => ['fields' => ['name_en', 'name_bn', 'sort_order'], 'max' => 80],
];

/** Label of a master-data column ("name_*" must not reuse the applicant's "Student name" labels). */
function master_label(string $field): string
{
    return t((str_starts_with($field, 'name_') ? 'master.' : 'field.') . $field);
}

/** Setting key => validation rules. */
const SETTING_FIELDS = [
    'institute_name_bn'         => 'required|max:150',
    'institute_name_en'         => 'required|max:150',
    'institute_address_bn'      => 'max:255',
    'institute_phone'           => 'max:50',
    'institute_email'           => 'email|max:120',
    'admission_instructions_bn' => 'required|max:5000',
];

function master_all(string $type): array
{
    isset(MASTER_TYPES[$type]) || throw new InvalidArgumentException('Unknown master type');
    return db_all("SELECT * FROM `$type` ORDER BY sort_order, id");
}

function master_find(string $type, int $id): ?array
{
    isset(MASTER_TYPES[$type]) || throw new InvalidArgumentException('Unknown master type');
    return db_row("SELECT * FROM `$type` WHERE id = ?", [$id]);
}

/** @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values] */
function validate_master(string $type, array $post, ?int $id): array
{
    $max = MASTER_TYPES[$type]['max'];
    $all = [
        'code'       => 'required|max:10',
        'name_en'    => "required|max:$max",
        'name_bn'    => "required|max:$max",
        'seats'      => 'numeric|max:4',
        'sort_order' => 'required|numeric|max:4',
    ];
    $rules = array_intersect_key($all, array_flip(MASTER_TYPES[$type]['fields']));
    $labels = [];
    foreach (array_keys($rules) as $f) {
        $labels[$f] = master_label($f);
    }
    if (isset($rules['code']) && is_string($post['code'] ?? null)) {
        $post['code'] = strtoupper(trim($post['code']));
    }

    $v = new Validator($post, $rules, $labels);
    $errors = $v->errors();
    $clean = [];
    foreach (array_keys($rules) as $f) {
        $clean[$f] = $v->value($f);
    }
    if (isset($rules['code']) && !isset($errors['code'])) {
        if (!preg_match('/^[A-Z0-9]{2,10}$/', $clean['code'])) {
            $errors['code'] = t('settings.code_format');
        } elseif (db_value('SELECT 1 FROM departments WHERE code = ? AND id <> ?', [$clean['code'], $id ?? 0]) !== null) {
            $errors['code'] = t('settings.code_taken');
        }
    }
    return [$errors, $clean];
}

/** Insert (id null) or update one row. */
function save_master(string $type, ?int $id, array $clean, bool $active): void
{
    $columns = MASTER_TYPES[$type]['fields'];
    $values = array_map(
        static fn(string $c): ?string => ($c === 'seats' && $clean[$c] === '') ? null : $clean[$c],
        $columns
    );
    $columns[] = 'is_active';
    $values[] = (int)$active;

    if ($id === null) {
        db_query(
            "INSERT INTO `$type` (" . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')',
            $values
        );
        $id = (int)db()->lastInsertId();
        $action = 'created';
    } else {
        $values[] = $id;
        db_query("UPDATE `$type` SET " . implode(' = ?, ', $columns) . ' = ? WHERE id = ?', $values);
        $action = 'updated';
    }
    log_activity("master.$action", $type, $id, $clean['name_en'] . ($active ? '' : ' (inactive)'));
}

/** @return bool false when applications use the row (deactivate it instead) */
function delete_master(string $type, int $id): bool
{
    $row = master_find($type, $id);
    if (!$row) {
        return true;
    }
    try {
        db_query("DELETE FROM `$type` WHERE id = ?", [$id]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1451) {   // referenced by a foreign key
            return false;
        }
        throw $e;
    }
    log_activity('master.deleted', $type, $id, $row['name_en']);
    return true;
}

/* ---------- Admission sessions ---------- */

function session_all(): array
{
    return db_all(
        'SELECT s.*, (SELECT COUNT(*) FROM applications a WHERE a.session_id = s.id AND a.deleted_at IS NULL) AS applications
           FROM admission_sessions s ORDER BY s.id DESC'
    );
}

/** @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values] */
function validate_admission_session(array $post): array
{
    $rules = [
        'title'        => 'required|max:60',
        'session_year' => 'required|year',
        'fee_amount'   => 'required',
        'start_date'   => 'required|date',
        'end_date'     => 'required|date',
    ];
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
    $clean['fee_amount'] = en_digits($clean['fee_amount']);
    if (!isset($errors['fee_amount']) && !preg_match('/^\d{1,7}(\.\d{1,2})?$/', $clean['fee_amount'])) {
        $errors['fee_amount'] = t('settings.fee_format');
    }
    if (!isset($errors['start_date']) && !isset($errors['end_date']) && $clean['end_date'] < $clean['start_date']) {
        $errors['end_date'] = t('settings.date_order');
    }
    return [$errors, $clean];
}

function save_admission_session(?int $id, array $d): void
{
    $values = [$d['title'], (int)$d['session_year'], $d['fee_amount'], $d['start_date'], $d['end_date']];
    if ($id === null) {
        db_query(
            'INSERT INTO admission_sessions (title, session_year, fee_amount, start_date, end_date) VALUES (?, ?, ?, ?, ?)',
            $values
        );
        $id = (int)db()->lastInsertId();
        $action = 'session.created';
    } else {
        db_query(
            'UPDATE admission_sessions SET title = ?, session_year = ?, fee_amount = ?, start_date = ?, end_date = ? WHERE id = ?',
            [...$values, $id]
        );
        $action = 'session.updated';
    }
    log_activity($action, 'session', $id, sprintf('%s, fee %s, %s to %s', $d['title'], $d['fee_amount'], $d['start_date'], $d['end_date']));
}

/** Only one session is active at a time; $active = false turns the given one off. */
function set_session_active(int $id, bool $active): void
{
    if (db_value('SELECT 1 FROM admission_sessions WHERE id = ?', [$id]) === null) {
        return;
    }
    if ($active) {
        db_query('UPDATE admission_sessions SET is_active = (id = ?)', [$id]);
    } else {
        db_query('UPDATE admission_sessions SET is_active = 0 WHERE id = ?', [$id]);
    }
    log_activity($active ? 'session.activated' : 'session.deactivated', 'session', $id);
}

/* ---------- Site settings ---------- */

/** @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values] */
function validate_site_settings(array $post): array
{
    $labels = [];
    foreach (array_keys(SETTING_FIELDS) as $f) {
        $labels[$f] = t('field.' . $f);
        if (is_string($post[$f] ?? null)) {
            $post[$f] = str_replace(["\r\n", "\r"], "\n", $post[$f]);
        }
    }
    $v = new Validator($post, SETTING_FIELDS, $labels);
    $clean = [];
    foreach (array_keys(SETTING_FIELDS) as $f) {
        $clean[$f] = $v->value($f);
    }
    return [$v->errors(), $clean];
}

function save_site_settings(array $clean): void
{
    $current = db_query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    $changed = [];
    foreach (array_keys(SETTING_FIELDS) as $key) {
        if (($current[$key] ?? '') !== $clean[$key]) {
            setting_save($key, $clean[$key]);
            $changed[] = $key;
        }
    }
    if ($changed) {
        log_activity('settings.updated', 'settings', null, implode(', ', $changed));
    }
}
