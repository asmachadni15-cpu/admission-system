<?php
declare(strict_types=1);

const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admission.php';
require_once APP_PATH . '/models/application.php';

$id  = (int)require_student()['id'];
$app = application_detail($id);
if ($app === null) {
    http_error(404);
}
if (!student_can_edit($app)) {
    flash('info', t('edit.locked'));
    redirect('student/');
}

$withChoice = student_can_change_choice($app);
$lists      = admission_lists();
// Keep the current choice selectable even if the office has since deactivated it.
$lists['departments'] += [(int)$app['department_id'] => $app['department_bn']];
$lists['shifts']      += [(int)$app['shift_id'] => $app['shift_bn']];
$values     = [];
foreach ([...STUDENT_EDIT_FIELDS, ...STUDENT_EDIT_CHOICE_FIELDS] as $f) {
    $values[$f] = (string)$app[$f];
}
$errors = [];

if (is_post()) {
    csrf_guard();
    [$errors, $clean] = validate_student_edit($_POST, $lists, $withChoice);
    $values = $_POST + $values;
    if (!$errors) {
        $saved = update_application_by_student($id, $clean);
        flash($saved ? 'success' : 'info', t($saved ? 'edit.saved' : 'edit.locked'));
        redirect('student/');
    }
    flash('error', t('admission.fix_errors'));
}
form_ctx($values, $errors);

render('layout/site_header', ['title' => t('edit.title')]);
?>
<div class="mx-auto max-w-2xl">
    <h1 class="text-2xl font-semibold text-ink-700"><?= te('edit.title') ?></h1>
    <p class="mt-1 mb-6 text-sm text-slate-600"><?= te('edit.subtitle') ?></p>

    <form method="post" action="<?= e(url('student/edit.php')) ?>" novalidate class="card">
        <div class="card-body space-y-4">
            <?= csrf_field() ?>
            <div class="grid gap-4 sm:grid-cols-2">
                <?php
                form_input('mobile_no', t('field.mobile_no'), ['type' => 'tel', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 11]]);
                form_input('email', t('field.email'), ['type' => 'email', 'required' => false, 'attrs' => ['maxlength' => 120]]);
                form_textarea('present_address', t('field.present_address'), ['attrs' => ['maxlength' => 255]]);
                form_textarea('permanent_address', t('field.permanent_address'), ['attrs' => ['maxlength' => 255]]);
                if ($withChoice) {
                    form_select('department_id', t('field.department_id'), $lists['departments']);
                    form_select('shift_id', t('field.shift_id'), $lists['shifts']);
                }
                ?>
            </div>
            <?php if (!$withChoice): ?>
                <p class="hint"><?= te('edit.choice_locked') ?></p>
            <?php endif; ?>
            <div class="flex flex-col gap-3 sm:flex-row">
                <button type="submit" class="btn-primary"><?= icon('save') ?><?= te('common.save') ?></button>
                <a href="<?= e(url('student/')) ?>" class="btn-secondary"><?= icon('close-line') ?><?= te('common.cancel') ?></a>
            </div>
        </div>
    </form>
</div>
<?php render('layout/site_footer'); ?>
