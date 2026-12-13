<?php
declare(strict_types=1);

const PANEL = 'public';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admission.php';

$session = active_session();

// Admission closed: show a message instead of the form.
if (!admission_open()) {
    if (is_ajax()) {
        json_response(['message' => t('admission.closed_text')], 403);
    }
    render('layout/site_header', ['title' => t('admission.closed_title')]);
    ?>
    <div class="card mx-auto max-w-lg text-center">
        <div class="card-body">
            <h1 class="mb-2 text-xl font-semibold text-ink-700"><?= te('admission.closed_title') ?></h1>
            <p class="text-sm text-slate-600"><?= te('admission.closed_text') ?></p>
            <a href="<?= e(url('')) ?>" class="btn-secondary mt-5"><?= icon('arrow-left') ?><?= te('common.back') ?></a>
        </div>
    </div>
    <?php
    render('layout/site_footer');
    exit;
}

$lists  = admission_lists();
$values = [];
$errors = [];

if (is_post()) {
    csrf_guard();
    [$errors, $clean] = validate_admission($_POST, $lists);
    $values = $_POST;
    $values['declaration']  = ($_POST['declaration'] ?? '') === '1' ? '1' : '';
    $values['same_address'] = ($_POST['same_address'] ?? '') === '1' ? '1' : '';

    if (!$errors && application_exists((int)$session['id'], (int)$clean['ssc_year'], $clean['ssc_roll'])) {
        $errors['ssc_roll'] = t('admission.duplicate');
    }

    $stored = [];
    $failure = '';
    $status = 500;
    if (!$errors && register_throttled()) {
        $failure = t('admission.throttled');
        $status = 429;
    } elseif (!$errors) {
        register_attempt();
        [$uploadErrors, $stored] = store_admission_uploads($_FILES);
        $errors += $uploadErrors;
    }

    if (!$errors && $failure === '') {
        try {
            $result = create_application($clean, $stored, $session);
            $_SESSION['admission_done'] = [
                'application_no' => $result['application_no'],
                'security_key'   => $result['security_key'],
                'name'           => $clean['name_bn'],
                'ssc_year'       => $clean['ssc_year'],
                'ssc_roll'       => $clean['ssc_roll'],
            ];
            if (is_ajax()) {
                json_response(['redirect' => url('admission/success.php')]);
            }
            redirect('admission/success.php');
        } catch (DuplicateApplicationException $e) {
            $errors['ssc_roll'] = t('admission.duplicate');
        } catch (Throwable $e) {
            log_error('create_application failed: ' . $e->getMessage());
            $failure = t('admission.failed');
        }
        // Failed after the files were stored: don't leave orphans behind.
        delete_uploads($stored);
    }
    $message = $errors ? t('admission.fix_errors') : $failure;
    if (is_ajax()) {
        json_response(['message' => $message, 'errors' => (object)$errors], $errors ? 422 : $status);
    }
    flash('error', $message);
}

/** One file input (field name = upload key, see ADMISSION_UPLOADS) with a client-side check message area. */
function file_field(string $name, string $label, string $hint, string $accept, int $maxKb, bool $pdf, string $span = ''): void
{
    form_input($name, $label, [
        'type' => 'file', 'hint' => $hint, 'span' => $span,
        'attrs' => [
            'accept' => $accept,
            'data-max-kb' => $maxKb,
            'data-msg-size' => t('admission.file_size_js', ['size' => bn_digits($maxKb)]),
            'data-msg-type' => t($pdf ? 'upload.bad_type_pdf' : 'upload.bad_type'),
            'data-types' => $pdf ? 'image/jpeg,image/png,application/pdf' : 'image/jpeg,image/png',
        ],
    ]);
    echo '<p id="', e($name), '-client-error" class="field-error hidden" role="alert"></p>';
}

form_ctx($values, $errors);
$genders = [];
foreach (ADMISSION_GENDERS as $g) {
    $genders[$g] = t('gender.' . $g);
}
$groups = [];
foreach (ADMISSION_GROUPS as $g) {
    $groups[$g] = t('group.' . $g);
}

render('layout/site_header', ['title' => t('admission.title')]);
?>
<div class="mx-auto max-w-4xl">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-ink-700"><?= te('admission.title') ?></h1>
        <p class="mt-1 text-sm text-slate-600">
            <?= te('admission.session') ?>: <strong><?= e(bn_digits($session['title'])) ?></strong> · <?= te('admission.subtitle') ?>
        </p>
    </div>

    <div id="form-alert" class="alert-error mb-4 hidden" role="alert"></div>

    <form id="admission-form" method="post" action="<?= e(url('admission/')) ?>" enctype="multipart/form-data" novalidate class="space-y-6"
          data-msg-failed="<?= te('admission.failed') ?>"
          data-msg-network="<?= te('admission.network_error') ?>"
          data-msg-expired="<?= te('error.419') ?>">
        <?= csrf_field() ?>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon('user-alt-3', 'mr-2') ?><?= te('admission.sec_personal') ?></h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <?php
                form_input('name_bn', t('field.name_bn'), ['attrs' => ['maxlength' => 120, 'autocomplete' => 'off', 'lang' => 'bn']]);
                form_input('name_en', t('field.name_en'), ['attrs' => ['maxlength' => 120, 'autocomplete' => 'name', 'lang' => 'en']]);
                form_input('father_name_bn', t('field.father_name_bn'), ['attrs' => ['maxlength' => 120, 'autocomplete' => 'off', 'lang' => 'bn']]);
                form_input('father_name_en', t('field.father_name_en'), ['attrs' => ['maxlength' => 120, 'autocomplete' => 'off', 'lang' => 'en']]);
                form_input('mother_name_bn', t('field.mother_name_bn'), ['attrs' => ['maxlength' => 120, 'autocomplete' => 'off', 'lang' => 'bn']]);
                form_input('mother_name_en', t('field.mother_name_en'), ['attrs' => ['maxlength' => 120, 'autocomplete' => 'off', 'lang' => 'en']]);
                form_input('date_of_birth', t('field.date_of_birth'), ['type' => 'date', 'attrs' => ['max' => date('Y-m-d', strtotime('-10 years')), 'autocomplete' => 'bday']]);
                form_select('gender', t('field.gender'), $genders);
                form_input('mobile_no', t('field.mobile_no'), ['type' => 'tel', 'hint' => '01XXXXXXXXX', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 11, 'autocomplete' => 'tel', 'placeholder' => '01XXXXXXXXX']]);
                form_input('email', t('field.email'), ['type' => 'email', 'required' => false, 'attrs' => ['maxlength' => 120, 'autocomplete' => 'email']]);
                ?>
            </div>
        </div></section>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon('location-pin', 'mr-2') ?><?= te('admission.sec_address') ?></h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <?php
                form_textarea('present_address', t('field.present_address'), ['attrs' => ['maxlength' => 255]]);
                form_textarea('permanent_address', t('field.permanent_address'), ['attrs' => ['maxlength' => 255]]);
                ?>
            </div>
            <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" id="same_address" name="same_address" value="1" class="h-4 w-4 accent-brand-600" <?= form_value('same_address') === '1' ? 'checked' : '' ?>>
                <?= te('admission.same_address') ?>
            </label>
        </div></section>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon('graduate', 'mr-2') ?><?= te('admission.sec_ssc') ?></h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                form_input('ssc_year', t('field.ssc_year'), ['attrs' => ['inputmode' => 'numeric', 'maxlength' => 4, 'placeholder' => date('Y') . ''], 'hint' => '']);
                form_input('ssc_roll', t('field.ssc_roll'), ['attrs' => ['inputmode' => 'numeric', 'maxlength' => 20, 'autocomplete' => 'off']]);
                form_select('ssc_board_id', t('field.ssc_board_id'), $lists['boards']);
                form_input('ssc_reg_no', t('field.ssc_reg_no'), ['attrs' => ['inputmode' => 'numeric', 'maxlength' => 30, 'autocomplete' => 'off']]);
                form_input('ssc_gpa', t('field.ssc_gpa'), ['attrs' => ['inputmode' => 'decimal', 'maxlength' => 4, 'placeholder' => '0.00 - 5.00']]);
                form_select('ssc_group', t('field.ssc_group'), $groups);
                ?>
            </div>
        </div></section>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon('institution', 'mr-2') ?><?= te('admission.sec_choice') ?></h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <?php
                form_select('department_id', t('field.department_id'), $lists['departments']);
                form_select('shift_id', t('field.shift_id'), $lists['shifts']);
                ?>
            </div>
        </div></section>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon('upload-alt', 'mr-2') ?><?= te('admission.sec_docs') ?></h2>

            <div class="mb-6 flex flex-col items-start gap-4 sm:flex-row">
                <img id="photo-preview" alt="" class="hidden h-32 w-28 rounded-md border border-slate-200 object-cover">
                <div class="grow">
                    <?php file_field('photo', t('field.photo'), t('admission.photo_hint'), 'image/jpeg,image/png', (int)config('upload.photo_max_kb', 300), false); ?>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <?php
                $docKb = (int)config('upload.doc_max_kb', 1024);
                file_field('confirmation', t('field.doc_confirmation'), t('admission.doc_hint_img', ['size' => bn_digits($docKb)]), 'image/jpeg,image/png', $docKb, false);
                file_field('payment', t('field.doc_payment'), t('admission.doc_hint_img', ['size' => bn_digits($docKb)]), 'image/jpeg,image/png', $docKb, false);
                file_field('transcript', t('field.doc_transcript'), t('admission.doc_hint_pdf', ['size' => bn_digits($docKb)]), 'image/jpeg,image/png,application/pdf', $docKb, true, 'sm:col-span-2');
                ?>
            </div>
            <noscript><p class="hint mt-4"><?= te('admission.retry_files') ?></p></noscript>
        </div></section>

        <section class="card"><div class="card-body">
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="declaration" value="1" class="mt-0.5 h-4 w-4 accent-brand-600" <?= form_value('declaration') === '1' ? 'checked' : '' ?>>
                <span><?= te('admission.declaration') ?></span>
            </label>
            <?php if (form_error('declaration') !== ''): ?>
                <p id="declaration-error" class="field-error"><?= e(form_error('declaration')) ?></p>
            <?php endif; ?>
        </div></section>

        <div class="flex flex-col-reverse items-center justify-between gap-3 sm:flex-row">
            <p class="text-sm text-slate-600">
                <?= te('admission.have_account') ?>
                <a href="<?= e(url('student/login.php')) ?>" class="font-medium text-brand-700 hover:underline"><?= te('nav.login') ?></a>
            </p>
            <button type="submit" class="btn-primary btn-lg w-full sm:w-auto"><?= icon('paper-plane') ?><?= te('admission.submit') ?></button>
        </div>
    </form>
</div>
<script src="<?= e(asset('js/admission.js')) ?>" defer></script>
<?php render('layout/site_footer'); ?>
