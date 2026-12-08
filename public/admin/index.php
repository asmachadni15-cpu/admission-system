<?php
declare(strict_types=1);

const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';

require_admin();
$stats       = application_stats();
$departments = db_all('SELECT id, name_en FROM departments ORDER BY sort_order, id');
$shifts      = db_all('SELECT id, name_en FROM shifts ORDER BY sort_order, id');
$recent      = application_search(application_filters([]), 1, 8)['rows'];

// [label, value, link query]
$tiles = [
    [t('dashboard.total'), $stats['total'], []],
    [t('status.pending'), $stats['status']['pending'], ['status' => 'pending']],
    [t('status.under_review'), $stats['status']['under_review'], ['status' => 'under_review']],
    [t('status.approved'), $stats['status']['approved'], ['status' => 'approved']],
    [t('status.rejected'), $stats['status']['rejected'], ['status' => 'rejected']],
    [t('status.waitlisted'), $stats['status']['waitlisted'], ['status' => 'waitlisted']],
    [t('dashboard.to_verify'), $stats['payment']['submitted'], ['payment_status' => 'submitted']],
    [t('dashboard.paid'), $stats['payment']['verified'], ['payment_status' => 'verified']],
];
$listUrl = static fn(array $q): string => url('admin/applications.php' . ($q ? '?' . http_build_query($q) : ''));

render('layout/admin_header', ['title' => t('nav.dashboard'), 'active' => 'dashboard']);
?>
<div class="space-y-6">
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <?php foreach ($tiles as [$label, $value, $query]): ?>
            <a href="<?= e($listUrl($query)) ?>" class="card block transition-colors hover:border-brand-500">
                <span class="block p-4">
                    <span class="block text-xs text-slate-500"><?= e($label) ?></span>
                    <span class="mt-1 block text-2xl font-semibold text-ink-700"><?= e($value) ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="card">
        <div class="card-body">
            <h2 class="section-title"><?= te('dashboard.by_choice') ?></h2>
            <div class="overflow-x-auto">
                <table class="table-simple">
                    <thead>
                    <tr>
                        <th scope="col"><?= te('field.department_id') ?></th>
                        <?php foreach ($shifts as $s): ?><th scope="col" class="text-right"><?= e($s['name_en']) ?></th><?php endforeach; ?>
                        <th scope="col" class="text-right"><?= te('list.total') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($departments as $d): ?>
                        <tr>
                            <td class="font-medium"><a class="hover:text-brand-700" href="<?= e($listUrl(['department_id' => $d['id']])) ?>"><?= e($d['name_en']) ?></a></td>
                            <?php foreach ($shifts as $s): ?>
                                <td class="text-right"><?= e($stats['matrix'][(int)$d['id']][(int)$s['id']] ?? 0) ?></td>
                            <?php endforeach; ?>
                            <td class="text-right font-semibold"><?= e(array_sum($stats['matrix'][(int)$d['id']] ?? [])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <div class="section-title flex items-center justify-between">
                <h2><?= te('dashboard.recent') ?></h2>
                <a class="text-sm font-medium text-brand-700 hover:underline" href="<?= e($listUrl([])) ?>"><?= te('dashboard.view_all') ?></a>
            </div>
            <?php render('partials/application_table', ['rows' => $recent]); ?>
        </div>
    </section>
</div>
<?php render('layout/admin_footer'); ?>
