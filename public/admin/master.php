<?php
declare(strict_types=1);

// Departments, shifts and boards: /admin/master.php?type=departments|shifts|boards[&edit=ID]
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/master.php';

require_admin('super_admin');

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (!isset(MASTER_TYPES[$type])) {
    http_error(404);
}
$fields  = MASTER_TYPES[$type]['fields'];
$page    = 'admin/master.php?type=' . $type;
$editId  = (int)filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editing = $editId > 0 ? master_find($type, $editId) : null;
$values  = $editing ? array_map('strval', $editing) : ['sort_order' => '0', 'is_active' => '1'];
$errors  = [];

if (is_post()) {
    csrf_guard();
    if (post('action') === 'delete') {
        $deleted = delete_master($type, (int)post('id'));
        flash($deleted ? 'success' : 'error', t($deleted ? 'settings.deleted' : 'settings.in_use'));
        redirect($page);
    }
    [$errors, $clean] = validate_master($type, $_POST, $editing ? $editId : null);
    $active = post('is_active') === '1';
    $values = $_POST + ['is_active' => ''];
    if (!$errors) {
        save_master($type, $editing ? $editId : null, $clean, $active);
        flash('success', t('settings.saved'));
        redirect($page);
    }
}
form_ctx($values, $errors);
$rows = master_all($type);

render('layout/admin_header', ['title' => t('nav.' . $type), 'active' => $type]);
?>
<div class="grid items-start gap-4 xl:grid-cols-3">
    <section class="card xl:col-span-2"><div class="card-body overflow-x-auto">
        <table class="table-simple">
            <thead><tr>
                <?php foreach ($fields as $f): ?><th scope="col"><?= e(master_label($f)) ?></th><?php endforeach; ?>
                <th scope="col"><?= te('field.status') ?></th>
                <th scope="col"><?= te('common.actions') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($fields as $f): ?><td><?= e($r[$f] ?? '—') ?></td><?php endforeach; ?>
                    <td><span class="<?= $r['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= te($r['is_active'] ? 'common.active' : 'common.inactive') ?></span></td>
                    <td>
                        <div class="flex gap-2">
                            <a class="btn-secondary" href="<?= e(url($page . '&edit=' . $r['id'])) ?>"><?= icon('ui-edit') ?><?= te('common.edit') ?></a>
                            <form method="post" action="<?= e(url($page)) ?>" data-confirm="<?= te('settings.delete_confirm') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                <button type="submit" class="btn-secondary text-accent-700"><?= icon('ui-delete') ?><?= te('common.delete') ?></button>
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
        <form method="post" action="<?= e(url($page . ($editing ? '&edit=' . $editId : ''))) ?>" class="space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php foreach ($fields as $f):
                $numeric = in_array($f, ['seats', 'sort_order'], true);
                form_input($f, master_label($f), [
                    'required' => $f !== 'seats',
                    'attrs' => $numeric ? ['inputmode' => 'numeric', 'maxlength' => 4]
                        : ['maxlength' => $f === 'code' ? 10 : MASTER_TYPES[$type]['max']],
                ]);
            endforeach; ?>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-brand-600" <?= form_value('is_active') === '1' ? 'checked' : '' ?>>
                <?= te('common.active') ?>
            </label>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary"><?= icon($editing ? 'save' : 'plus') ?><?= te($editing ? 'common.save' : 'common.add') ?></button>
                <?php if ($editing): ?><a class="btn-secondary" href="<?= e(url($page)) ?>"><?= icon('close-line') ?><?= te('common.cancel') ?></a><?php endif; ?>
            </div>
        </form>
    </div></section>
</div>
<?php render('layout/admin_footer'); ?>
