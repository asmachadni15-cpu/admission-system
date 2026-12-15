<?php
declare(strict_types=1);

const PANEL = 'admin';
require __DIR__ . '/../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';

require_admin();
$filters = application_filters($_GET);
$result  = application_search($filters, (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT));

// Inactive departments/shifts stay filterable: old applications may use them.
$departments = array_column(db_all('SELECT id, name_en FROM departments ORDER BY sort_order, id'), 'name_en', 'id');
$shifts      = array_column(db_all('SELECT id, name_en FROM shifts ORDER BY sort_order, id'), 'name_en', 'id');
$statuses = [];
foreach (APPLICATION_STATUSES as $s) {
    $statuses[$s] = t('status.' . $s);
}
$payments = [];
foreach (PAYMENT_STATUSES as $s) {
    $payments[$s] = t('payment.' . $s);
}

$pageUrl = static function (int $page) use ($filters): string {
    $query = array_filter($filters, static fn(string $v): bool => $v !== '') + ['page' => $page];
    return url('admin/applications.php?' . http_build_query($query));
};
$any = ['required' => false, 'placeholder' => t('list.all')];
form_ctx($filters);

render('layout/admin_header', ['title' => t('nav.applications'), 'active' => 'applications']);
?>
<div class="space-y-4">
    <form method="get" action="<?= e(url('admin/applications.php')) ?>" class="card">
        <div class="card-body">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <?php
                form_input('q', t('common.search'), ['required' => false, 'span' => 'sm:col-span-2', 'attrs' => ['maxlength' => 100, 'placeholder' => t('list.search')]]);
                form_input('ssc_year', t('field.ssc_year'), ['required' => false, 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 4]]);
                form_select('department_id', t('field.department_id'), $departments, $any);
                form_select('shift_id', t('field.shift_id'), $shifts, $any);
                form_select('status', t('field.status'), $statuses, $any);
                form_select('payment_status', t('field.payment_status'), $payments, $any);
                form_input('from', t('list.from'), ['type' => 'date', 'required' => false]);
                form_input('to', t('list.to'), ['type' => 'date', 'required' => false]);
                ?>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary"><?= icon('filter') ?><?= te('list.filter') ?></button>
                    <a href="<?= e(url('admin/applications.php')) ?>" class="btn-secondary"><?= icon('refresh') ?><?= te('common.reset') ?></a>
                </div>
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card-body">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-slate-600"><?= e(t('list.count', ['count' => $result['total']])) ?></p>
                <?php if ($result['total'] > 0 && admin_can('applications.export')): ?>
                    <a class="btn-secondary" href="<?= e(url('admin/export.php?' . http_build_query(array_filter($filters, static fn(string $v): bool => $v !== '')))) ?>"><?= icon('download') ?><?= te('list.export') ?></a>
                <?php endif; ?>
            </div>
            <?php render('partials/application_table', ['rows' => $result['rows']]); ?>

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
        </div>
    </section>
</div>
<?php render('layout/admin_footer'); ?>
