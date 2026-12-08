<?php
declare(strict_types=1);

// Institute information and home page instructions.
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/master.php';

require_admin('super_admin');

$values = [];
foreach (array_keys(SETTING_FIELDS) as $key) {
    $values[$key] = setting($key);
}
$errors = [];

if (is_post()) {
    csrf_guard();
    [$errors, $clean] = validate_site_settings($_POST);
    $values = $clean;
    if (!$errors) {
        save_site_settings($clean);
        flash('success', t('settings.saved'));
        redirect('admin/settings.php');
    }
}
form_ctx($values, $errors);

render('layout/admin_header', ['title' => t('nav.settings'), 'active' => 'settings']);
?>
<form method="post" action="<?= e(url('admin/settings.php')) ?>" class="max-w-3xl space-y-4">
    <?= csrf_field() ?>
    <section class="card"><div class="card-body">
        <h2 class="section-title"><?= icon('institution', 'mr-2') ?><?= te('settings.institute') ?></h2>
        <p class="hint mb-4"><?= te('settings.institute_help') ?></p>
        <div class="grid gap-4 sm:grid-cols-2">
            <?php
            form_input('institute_name_bn', t('field.institute_name_bn'), ['attrs' => ['maxlength' => 150, 'lang' => 'bn']]);
            form_input('institute_name_en', t('field.institute_name_en'), ['attrs' => ['maxlength' => 150]]);
            form_input('institute_address_bn', t('field.institute_address_bn'), ['required' => false, 'span' => 'sm:col-span-2', 'attrs' => ['maxlength' => 255, 'lang' => 'bn']]);
            form_input('institute_phone', t('field.institute_phone'), ['required' => false, 'attrs' => ['maxlength' => 50]]);
            form_input('institute_email', t('field.institute_email'), ['type' => 'email', 'required' => false, 'attrs' => ['maxlength' => 120]]);
            ?>
        </div>
    </div></section>

    <section class="card"><div class="card-body">
        <h2 class="section-title"><?= icon('info-circle', 'mr-2') ?><?= te('settings.instructions') ?></h2>
        <?php form_textarea('admission_instructions_bn', t('field.admission_instructions_bn'), ['rows' => 10, 'hint' => t('settings.instructions_help'), 'attrs' => ['maxlength' => 5000, 'lang' => 'bn']]); ?>
    </div></section>

    <button type="submit" class="btn-primary"><?= icon('save') ?><?= te('common.save') ?></button>
</form>
<?php render('layout/admin_footer'); ?>
