<?php
declare(strict_types=1);

// Activity log viewer (read only).
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admin.php';

require_admin('super_admin');

$who    = is_string($_GET['who'] ?? null) ? $_GET['who'] : '';
$action = is_string($_GET['what'] ?? null) ? $_GET['what'] : '';

$people = ['student' => t('activity.student')] + array_column(admin_all(), 'username', 'id');
$actions = [];
foreach (db_all('SELECT DISTINCT action FROM activity_logs ORDER BY action') as $row) {
    $actions[$row['action']] = t('log.' . $row['action'], [], $row['action']);
}
$who    = isset($people[$who]) ? $who : '';
$action = isset($actions[$action]) ? $action : '';
$result = activity_search($who, $action, (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT));

$pageUrl = static fn(int $page): string => url('admin/activity.php?' . http_build_query(
    array_filter(['who' => $who, 'what' => $action], static fn(string $v): bool => $v !== '') + ['page' => $page]
));
form_ctx(['who' => $who, 'what' => $action]);
$any = ['required' => false, 'placeholder' => t('list.all')];

render('layout/admin_header', ['title' => t('nav.activity'), 'active' => 'activity']);
?>
<div class="space-y-4">
    <form method="get" action="<?= e(url('admin/activity.php')) ?>" class="card">
        <div class="card-body grid gap-3 sm:grid-cols-3">
            <?php
            form_select('who', t('activity.who'), $people, $any);
            form_select('what', t('activity.action'), $actions, $any);
            ?>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary"><?= icon('filter') ?><?= te('list.filter') ?></button>
                <a href="<?= e(url('admin/activity.php')) ?>" class="btn-secondary"><?= icon('refresh') ?><?= te('common.reset') ?></a>
            </div>
        </div>
    </form>

    <section class="card"><div class="card-body">
        <?php if (!$result['rows']): ?>
            <p class="text-sm text-slate-500"><?= te('activity.empty') ?></p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="table-simple">
                    <thead><tr>
                        <th scope="col"><?= te('activity.when') ?></th>
                        <th scope="col"><?= te('activity.who') ?></th>
                        <th scope="col"><?= te('activity.action') ?></th>
                        <th scope="col"><?= te('activity.target') ?></th>
                        <th scope="col"><?= te('activity.details') ?></th>
                        <th scope="col"><?= te('activity.ip') ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($result['rows'] as $r): ?>
                        <tr>
                            <td class="whitespace-nowrap"><?= e(format_date($r['created_at'], true)) ?></td>
                            <td><?= e($r['username'] ?? t('activity.student')) ?></td>
                            <td><?= e(t('log.' . $r['action'], [], $r['action'])) ?></td>
                            <td class="whitespace-nowrap">
                                <?php if ($r['application_no'] !== null): ?>
                                    <a class="text-brand-700 hover:underline" href="<?= e(url('admin/application.php?id=' . $r['entity_id'])) ?>"><?= e($r['application_no']) ?></a>
                                <?php elseif ($r['entity_id'] !== null): ?>
                                    <?= e($r['entity'] . ' #' . $r['entity_id']) ?>
                                <?php else: ?>
                                    <?= e($r['entity'] ?? '') ?>
                                <?php endif; ?>
                            </td>
                            <td class="break-words"><?= e($r['details']) ?></td>
                            <td><?= e($r['ip']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($result['pages'] > 1): ?>
            <nav class="mt-4 flex items-center justify-between gap-3 text-sm" aria-label="pagination">
                <?php if ($result['page'] > 1): ?>
                    <a class="btn-secondary" href="<?= e($pageUrl($result['page'] - 1)) ?>"><?= icon('arrow-left') ?><?= te('list.prev') ?></a>
                <?php else: ?><span></span><?php endif; ?>
                <span class="text-slate-600"><?= e(t('list.page', ['page' => $result['page'], 'pages' => $result['pages']])) ?></span>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn-secondary" href="<?= e($pageUrl($result['page'] + 1)) ?>"><?= te('list.next') ?><?= icon('arrow-right') ?></a>
                <?php else: ?><span></span><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div></section>
</div>
<?php render('layout/admin_footer'); ?>
