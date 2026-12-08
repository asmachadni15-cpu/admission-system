<?php
declare(strict_types=1);

// Admission sessions: fee, open/close dates, which one is active.
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/master.php';

require_admin('super_admin');

$sessions = session_all();
$byId     = array_column($sessions, null, 'id');
$editId   = (int)filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editing  = $byId[$editId] ?? null;
$values   = $editing ? array_map('strval', $editing) : ['session_year' => date('Y')];
$errors   = [];

if (is_post()) {
    csrf_guard();
    $action = post('action');
    if ($action === 'activate' || $action === 'deactivate') {
        set_session_active((int)post('id'), $action === 'activate');
        flash('success', t('settings.saved'));
        redirect('admin/sessions.php');
    }
    [$errors, $clean] = validate_admission_session($_POST);
    $values = $_POST;
    if (!$errors) {
        save_admission_session($editing ? $editId : null, $clean);
        flash('success', t('settings.saved'));
        redirect('admin/sessions.php');
    }
}
form_ctx($values, $errors);
$formAction = url('admin/sessions.php' . ($editing ? '?edit=' . $editId : ''));

render('layout/admin_header', ['title' => t('nav.sessions'), 'active' => 'sessions']);
?>
<div class="space-y-4">
    <p class="<?= admission_open() ? 'alert-success' : 'alert-warning' ?>"><?= te(admission_open() ? 'settings.open_now' : 'settings.closed_now') ?></p>

    <div class="space-y-4">
        <section class="card"><div class="card-body overflow-x-auto">
            <table class="table-simple whitespace-nowrap">
                <thead><tr>
                    <th scope="col"><?= te('field.title') ?></th>
                    <th scope="col"><?= te('settings.period') ?></th>
                    <th scope="col"><?= te('action.fee') ?></th>
                    <th scope="col"><?= te('settings.applications') ?></th>
                    <th scope="col"><?= te('field.status') ?></th>
                    <th scope="col"><?= te('common.actions') ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($sessions as $s): ?>
                    <tr>
                        <td class="font-medium"><?= e($s['title']) ?></td>
                        <td><?= e(format_date($s['start_date'])) ?> – <?= e(format_date($s['end_date'])) ?></td>
                        <td><?= e(money($s['fee_amount'])) ?></td>
                        <td><?= e($s['applications']) ?></td>
                        <td><span class="<?= $s['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= te($s['is_active'] ? 'common.active' : 'common.inactive') ?></span></td>
                        <td>
                            <div class="flex gap-2">
                                <a class="btn-secondary" href="<?= e(url('admin/sessions.php?edit=' . $s['id'])) ?>"><?= icon('ui-edit') ?><?= te('common.edit') ?></a>
                                <?php $toggle = $s['is_active'] ? 'deactivate' : 'activate'; ?>
                                <form method="post" action="<?= e(url('admin/sessions.php')) ?>" data-confirm="<?= te('settings.' . $toggle . '_confirm') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="<?= e($toggle) ?>">
                                    <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                                    <button type="submit" class="btn-secondary"><?= icon('ui-power') ?><?= te('settings.' . $toggle) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div></section>

        <section class="card"><div class="card-body">
            <h2 class="section-title"><?= icon($editing ? 'ui-edit' : 'plus', 'mr-2') ?><?= te($editing ? 'settings.edit_title' : 'settings.add_title') ?></h2>
            <form method="post" action="<?= e($formAction) ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <?php
                form_input('title', t('field.title'), ['attrs' => ['maxlength' => 60, 'placeholder' => '2027-2028']]);
                form_input('session_year', t('field.session_year'), ['attrs' => ['inputmode' => 'numeric', 'maxlength' => 4]]);
                form_input('fee_amount', t('field.fee_amount'), ['hint' => t('settings.session_help'), 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]);
                form_input('start_date', t('field.start_date'), ['type' => 'date']);
                form_input('end_date', t('field.end_date'), ['type' => 'date']);
                ?>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary"><?= icon($editing ? 'save' : 'plus') ?><?= te($editing ? 'common.save' : 'common.add') ?></button>
                    <?php if ($editing): ?><a class="btn-secondary" href="<?= e(url('admin/sessions.php')) ?>"><?= icon('close-line') ?><?= te('common.cancel') ?></a><?php endif; ?>
                </div>
            </form>
        </div></section>
    </div>
</div>
<?php render('layout/admin_footer'); ?>
