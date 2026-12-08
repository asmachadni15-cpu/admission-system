<?php
declare(strict_types=1);

const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admin.php';

$admin  = require_admin();
$errors = [];

if (is_post()) {
    csrf_guard();
    // Passwords are read untrimmed.
    $raw = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $errors = change_own_password($admin, $raw('current_password'), $raw('new_password'), $raw('confirm_password'));
    if (!$errors) {
        flash('success', t('password.saved'));
        redirect('admin/password.php');
    }
}
form_ctx([], $errors);

render('layout/admin_header', ['title' => t('nav.password'), 'active' => 'password']);
?>
<form method="post" action="<?= e(url('admin/password.php')) ?>" class="card max-w-md">
    <div class="card-body space-y-4">
        <?= csrf_field() ?>
        <?php
        form_input('current_password', t('field.current_password'), ['type' => 'password', 'attrs' => ['maxlength' => 200, 'required' => 'required', 'autocomplete' => 'current-password']]);
        form_input('new_password', t('field.new_password'), ['type' => 'password', 'hint' => t('password.rules'), 'attrs' => ['maxlength' => 72, 'required' => 'required', 'autocomplete' => 'new-password']]);
        form_input('confirm_password', t('field.confirm_password'), ['type' => 'password', 'attrs' => ['maxlength' => 72, 'required' => 'required', 'autocomplete' => 'new-password']]);
        ?>
        <button type="submit" class="btn-primary"><?= icon('save') ?><?= te('common.save') ?></button>
    </div>
</form>
<?php render('layout/admin_footer'); ?>
