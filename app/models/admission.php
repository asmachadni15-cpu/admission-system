<?php
declare(strict_types=1);

/** Raised when the same SSC year + roll already applied in this admission session. */
final class DuplicateApplicationException extends RuntimeException
{
}

const ADMISSION_GROUPS = ['science', 'humanities', 'business', 'vocational'];
const ADMISSION_GENDERS = ['male', 'female', 'other'];

/**
 * Upload fields on the form: key => [DB column, upload subfolder, allow PDF, max-size config key].
 * The key is also the `type` accepted by student/file.php and admin/file.php.
 */
const ADMISSION_UPLOADS = [
    'photo'        => ['photo_path',            'photos', false, 'upload.photo_max_kb'],
    'confirmation' => ['doc_confirmation_path', 'docs',   false, 'upload.doc_max_kb'],
    'transcript'   => ['doc_transcript_path',   'docs',   true,  'upload.doc_max_kb'],
    'payment'      => ['doc_payment_path',      'docs',   false, 'upload.doc_max_kb'],
];

/** type => DB column (whitelist for the file-serving endpoints). */
const ADMISSION_FILE_COLUMNS = [
    'photo'        => 'photo_path',
    'confirmation' => 'doc_confirmation_path',
    'transcript'   => 'doc_transcript_path',
    'payment'      => 'doc_payment_path',
];

/** Form fields that are plain text inputs (everything except photo / declaration / same_address). */
const ADMISSION_FIELDS = [
    'name_bn', 'name_en', 'father_name_bn', 'father_name_en', 'mother_name_bn', 'mother_name_en',
    'date_of_birth', 'gender', 'mobile_no', 'email', 'present_address', 'permanent_address',
    'ssc_year', 'ssc_roll', 'ssc_board_id', 'ssc_reg_no', 'ssc_gpa', 'ssc_group',
    'department_id', 'shift_id',
];

/** Active dropdown data used by the form. */
function admission_lists(): array
{
    return [
        'departments' => array_column(db_all('SELECT id, name_bn FROM departments WHERE is_active = 1 ORDER BY sort_order, id'), 'name_bn', 'id'),
        'shifts'      => array_column(db_all('SELECT id, name_bn FROM shifts WHERE is_active = 1 ORDER BY sort_order, id'), 'name_bn', 'id'),
        'boards'      => array_column(db_all('SELECT id, name_bn FROM boards WHERE is_active = 1 ORDER BY sort_order, id'), 'name_bn', 'id'),
    ];
}

/**
 * Validate a submitted admission form.
 * @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values]
 */
function validate_admission(array $post, array $lists): array
{
    $same = ($post['same_address'] ?? '') === '1';
    if ($same) {
        $post['permanent_address'] = $post['present_address'] ?? '';
    }

    $labels = [];
    foreach (ADMISSION_FIELDS as $f) {
        $labels[$f] = t('field.' . $f);
    }

    $v = new Validator($post, [
        'name_bn'           => 'required|bn_text|max:120',
        'name_en'           => 'required|en_text|max:120',
        'father_name_bn'    => 'required|bn_text|max:120',
        'father_name_en'    => 'required|en_text|max:120',
        'mother_name_bn'    => 'required|bn_text|max:120',
        'mother_name_en'    => 'required|en_text|max:120',
        'date_of_birth'     => 'required|past_date',
        'gender'            => 'required|in:' . implode(',', ADMISSION_GENDERS),
        'mobile_no'         => 'required|mobile_bd',
        'email'             => 'email|max:120',
        'present_address'   => 'required|max:255',
        'permanent_address' => 'required|max:255',
        'ssc_year'          => 'required|year',
        'ssc_roll'          => 'required|numeric|max:20',
        'ssc_board_id'      => 'required|numeric',
        'ssc_reg_no'        => 'required|numeric|min:6|max:30',
        'ssc_gpa'           => 'required|gpa',
        'ssc_group'         => 'required|in:' . implode(',', ADMISSION_GROUPS),
        'department_id'     => 'required|numeric',
        'shift_id'          => 'required|numeric',
    ], $labels);

    $errors = $v->errors();
    $clean  = [];
    foreach (ADMISSION_FIELDS as $f) {
        $clean[$f] = $v->value($f);
    }

    // Reference-data checks (only if the basic format passed).
    foreach (['ssc_board_id' => 'boards', 'department_id' => 'departments', 'shift_id' => 'shifts'] as $field => $list) {
        if (!isset($errors[$field]) && !array_key_exists((int)$clean[$field], $lists[$list])) {
            $errors[$field] = t('validation.in', ['label' => $labels[$field]]);
        }
    }
    // SSC year must be plausible: within the last 12 years, not in the future.
    if (!isset($errors['ssc_year'])) {
        $y = (int)$clean['ssc_year'];
        if ($y > (int)date('Y') || $y < (int)date('Y') - 12) {
            $errors['ssc_year'] = t('validation.year', ['label' => $labels['ssc_year']]);
        }
    }
    // Age sanity: at least 10 years old.
    if (!isset($errors['date_of_birth']) && $clean['date_of_birth'] > date('Y-m-d', strtotime('-10 years'))) {
        $errors['date_of_birth'] = t('validation.past_date', ['label' => $labels['date_of_birth']]);
    }
    if (($post['declaration'] ?? '') !== '1') {
        $errors['declaration'] = t('admission.declaration_required');
    }

    return [$errors, $clean];
}

function application_exists(int $sessionId, int $year, string $roll): bool
{
    return db_value(
        'SELECT 1 FROM applications WHERE session_id = ? AND ssc_year = ? AND ssc_roll = ? LIMIT 1',
        [$sessionId, $year, $roll]
    ) !== null;
}

/**
 * Store every uploaded file of the form. All-or-nothing: if any file is rejected, the ones already
 * stored are deleted again.
 * @return array{0: array<string,string>, 1: array<string,string>} [errors by field, stored paths by upload key]
 */
function store_admission_uploads(array $files): array
{
    $errors = [];
    $stored = [];
    foreach (ADMISSION_UPLOADS as $key => [$column, $subdir, $allowPdf, $maxKey]) {
        try {
            $stored[$key] = save_upload($files[$key] ?? [], $subdir, (int)config($maxKey, 1024), $allowPdf);
        } catch (RuntimeException $e) {
            $errors[$key] = t($e->getMessage());
        }
    }
    if ($errors) {
        delete_uploads($stored);
        $stored = [];
    }
    return [$errors, $stored];
}

/**
 * Insert the application, issue the application number and a fresh security key — all in one transaction.
 * @return array{id:int, application_no:string, security_key:string}
 * @throws DuplicateApplicationException
 */
/** @param array<string,string> $files stored upload paths by upload key (see ADMISSION_UPLOADS) */
function create_application(array $d, array $files, array $session): array
{
    $key = generate_security_key();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        db_query(
            'INSERT INTO applications
               (session_id, name_bn, name_en, father_name_bn, father_name_en, mother_name_bn, mother_name_en,
                date_of_birth, gender, mobile_no, email, present_address, permanent_address,
                photo_path, doc_confirmation_path, doc_transcript_path, doc_payment_path,
                ssc_year, ssc_roll, ssc_board_id, ssc_reg_no, ssc_gpa, ssc_group,
                department_id, shift_id, security_key_hash, payment_status)
             VALUES (?,?,?,?,?,?,?, ?,?,?,?,?,?, ?,?,?,?, ?,?,?,?,?,?, ?,?,?,?)',
            [
                $session['id'], $d['name_bn'], $d['name_en'], $d['father_name_bn'], $d['father_name_en'],
                $d['mother_name_bn'], $d['mother_name_en'],
                $d['date_of_birth'], $d['gender'], $d['mobile_no'], $d['email'] !== '' ? $d['email'] : null,
                $d['present_address'], $d['permanent_address'],
                $files['photo'], $files['confirmation'], $files['transcript'], $files['payment'],
                (int)$d['ssc_year'], $d['ssc_roll'], (int)$d['ssc_board_id'], $d['ssc_reg_no'],
                $d['ssc_gpa'] !== '' ? $d['ssc_gpa'] : null, $d['ssc_group'],
                (int)$d['department_id'], (int)$d['shift_id'],
                password_hash($key, PASSWORD_DEFAULT),
                'submitted',
            ]
        );
        $id = (int)$pdo->lastInsertId();
        $no = sprintf('FPI-%d-%06d', (int)$session['session_year'], $id);
        db_query('UPDATE applications SET application_no = ? WHERE id = ?', [$no, $id]);
        // The uploaded bank receipt is the payment submission; the amount is the session fee.
        db_query(
            "INSERT INTO payments (application_id, method, amount, proof_path) VALUES (?, 'bank', ?, ?)",
            [$id, $session['fee_amount'], $files['payment']]
        );
        db_query(
            'INSERT INTO application_status_history (application_id, from_status, to_status) VALUES (?, NULL, ?)',
            [$id, 'pending']
        );
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (($e->errorInfo[1] ?? 0) === 1062) {   // unique key: same session + SSC year + roll
            throw new DuplicateApplicationException('duplicate', 0, $e);
        }
        throw $e;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'application_no' => $no, 'security_key' => $key];
}
