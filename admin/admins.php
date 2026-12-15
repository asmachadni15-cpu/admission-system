<?php
declare(strict_types=1);

// Admin accounts: create, edit, disable, reset password. Admin role only.
const PANEL = 'admin';
require __DIR__ . '/../app/bootstrap.php';
require_once APP_PATH . '/models/admin.php';

$admin   = require_admin('manage');
$me      = (int)$admin['id'];
$editId  = (int)filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editing = $editId > 0 ? admin_find($editId) : null;
$values  = $editing ? array_map('strval', $editing) : ['role' => 'readonly'];
$errors  = [];

if (is_post()) {
    csrf_guard();
    if (post('action') === 'reset') {
        $id = (int)post('id');
        $password = reset_admin_password($id, $me);
        if ($password === null) {
            flash('error', t('admins.not_allowed'));
        } else {
            $_SESSION['issued_password'] = ['name' => admin_find($id)['username'], 'password' => $password];
        }
        redirect('admin/admins.php');
    }

    $self = $editing && $editId === $me;
    $input = $self ? ['role' => 'admin'] + $_POST : $_POST;
    $active = $self || post('is_active') === '1';
    [$errors, $clean] = validate_admin($input, !$editing);
    $values = $input + ['is_active' => ''] + $values;
    if (!$errors) {
        if (!$editing) {
            $_SESSION['issued_password'] = ['name' => $clean['username'], 'password' => create_admin($clean)];
        } elseif (update_admin($editId, $clean, $active, $me)) {
            flash('success', t('settings.saved'));
        } else {
            flash('error', t('admins.not_allowed'));
        }
        redirect('admin/admins.php');
    }
}

// A generated password is shown exactly once.
$issued = $_SESSION['issued_password'] ?? null;
unset($_SESSION['issued_password']);
form_ctx($values, $errors);

$roles = [];
foreach (ADMIN_ROLES as $r) {
    $roles[$r] = t('role.' . $r);
}
$self = $editing && $editId === $me;

render('layout/admin_header', ['title' => t('nav.admins'), 'active' => 'admins']);
?>
<div class="space-y-4">
    <?php if (is_array($issued)): ?>
        <div class="alert-warning" role="alert">
            <p class="font-medium"><?= e(t('admins.new_password', ['name' => $issued['name']])) ?></p>
            <p class="mt-2 flex flex-wrap items-center gap-3">
                <span id="new-password" class="select-all font-mono text-xl font-bold text-ink-900"><?= e($issued['password']) ?></span>
                <button type="button" class="btn-secondary" data-copy="#new-password" data-copied="<?= te('action.copied') ?>"><?= icon('ui-copy') ?><?= te('action.copy') ?></button>
            </p>
        </div>
    <?php endif; ?>

    <div class="space-y-4">
        <section class="card"><div class="card-body overflow-x-auto">
            <table class="table-simple whitespace-nowrap">
                <thead><tr>
                    <th scope="col"><?= te('field.username') ?></th>
                    <th scope="col"><?= te('field.full_name') ?></th>
                    <th scope="col"><?= te('field.role') ?></th>
                    <th scope="col"><?= te('field.status') ?></th>
                    <th scope="col"><?= te('admins.last_login') ?></th>
                    <th scope="col"><?= te('common.actions') ?></th>
                </tr></thead>
                <tbody>
                <?php foreach (admin_all() as $a): ?>
                    <tr>
                        <td class="font-medium"><?= e($a['username']) ?></td>
                        <td><?= e($a['full_name']) ?></td>
                        <td><?= te('role.' . $a['role']) ?></td>
                        <td><span class="<?= $a['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= te($a['is_active'] ? 'common.active' : 'common.inactive') ?></span></td>
                        <td><?= e($a['last_login_at'] ? format_date($a['last_login_at'], true) : t('admins.never')) ?></td>
                        <td>
                            <div class="flex gap-2">
                                <a class="btn-secondary" href="<?= e(url('admin/admins.php?edit=' . $a['id'])) ?>"><?= icon('ui-edit') ?><?= te('common.edit') ?></a>
                                <?php if ((int)$a['id'] !== $me): ?>
                                    <form method="post" action="<?= e(url('admin/admins.php')) ?>" data-confirm="<?= te('admins.reset_confirm') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reset">
                                        <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                                        <button type="submit" class="btn-secondary"><?= icon('key') ?><?= te('admins.reset') ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div></section>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon($editing ? 'ui-edit' : 'plus', 'mr-2') ?><?= e($editing ? t('admins.edit_title', ['name' => $editing['username']]) : t('admins.add_title')) ?></h2>
            <form method="post" action="<?= e(url('admin/admins.php' . ($editing ? '?edit=' . $editId : ''))) ?>" class="grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <?php
                if (!$editing) {
                    form_input('username', t('field.username'), ['attrs' => ['maxlength' => 50, 'autocomplete' => 'off', 'autocapitalize' => 'none']]);
                }
                form_input('full_name', t('field.full_name'), ['attrs' => ['maxlength' => 100]]);
                form_input('email', t('field.email'), ['type' => 'email', 'required' => false, 'attrs' => ['maxlength' => 120]]);
                if (!$self) {
                    form_select('role', t('field.role'), $roles);
                }
                ?>
                <div class="col-span-full">
                <?php if ($self): ?>
                    <p class="hint"><?= te('admins.self_hint') ?></p>
                <?php elseif ($editing): ?>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-brand-600" <?= form_value('is_active') === '1' ? 'checked' : '' ?>>
                        <?= te('common.active') ?>
                    </label>
                    <p class="hint"><?= te('admins.disable_hint') ?></p>
                <?php endif; ?>
                </div>
                <div class="col-span-full flex gap-2">
                    <button type="submit" class="btn-primary"><?= icon($editing ? 'save' : 'plus') ?><?= te($editing ? 'common.save' : 'common.add') ?></button>
                    <?php if ($editing): ?><a class="btn-secondary" href="<?= e(url('admin/admins.php')) ?>"><?= icon('close-line') ?><?= te('common.cancel') ?></a><?php endif; ?>
                </div>
            </form>
        </div></section>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon('key', 'mr-2') ?><?= te('admins.roles_title') ?></h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <?php foreach (ADMIN_ROLES as $r): ?>
                    <div><dt class="font-medium"><?= te('role.' . $r) ?></dt><dd class="text-slate-600"><?= te('role_help.' . $r) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </div></section>
    </div>
</div>
<?php render('layout/admin_footer'); ?>
