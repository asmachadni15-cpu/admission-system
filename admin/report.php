<?php
declare(strict_types=1);

// Financial report: admission fee collected per day. /admin/report.php?from=Y-m-d&to=Y-m-d[&export=csv]
const PANEL = 'admin';
require __DIR__ . '/../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';
require_once APP_PATH . '/models/payment.php';

require_admin();

$date = static function (string $key, string $default): string {
    $v = is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return $d !== false && $d->format('Y-m-d') === $v ? $v : $default;
};
$today = date('Y-m-d');
$from  = $date('from', date('Y-m-01'));
$to    = $date('to', $today);
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

if (($_GET['export'] ?? '') === 'csv') {
    $rows = collection_payments($from, $to);
    log_activity('report.export', 'payments', null, count($rows) . " rows, $from to $to");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="collection-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['submitted_at', 'application_no', 'name', 'ssc_roll', 'ssc_year', 'department', 'amount', 'payment_status', 'receipt_no'], ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_cell', [
            $r['created_at'], $r['application_no'], $r['name_en'], $r['ssc_roll'], $r['ssc_year'], $r['department_en'],
            $r['fee_paid'], $r['payment_status'], $r['receipt_no'],
        ]), ',', '"', '');
    }
    fclose($out);
    exit;
}

$total    = collection_total($from, $to);
$days     = collection_by_day($from, $to);
$payments = $from === $to ? collection_payments($from, $to) : [];
$reportUrl = static fn(string $f, string $t, array $extra = []): string
    => url('admin/report.php?' . http_build_query(['from' => $f, 'to' => $t] + $extra));
$presets = [
    'report.today'      => [$today, $today],
    'report.this_month' => [date('Y-m-01'), $today],
    'report.last_month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-d', strtotime('last day of last month'))],
];
form_ctx(['from' => $from, 'to' => $to]);

render('layout/admin_header', ['title' => t('nav.report'), 'active' => 'report']);
?>
<div class="space-y-4">
    <form method="get" action="<?= e(url('admin/report.php')) ?>" class="card no-print">
        <div class="card-body">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <?php
                form_input('from', t('report.from'), ['type' => 'date', 'required' => false]);
                form_input('to', t('report.to'), ['type' => 'date', 'required' => false]);
                ?>
                <div class="flex flex-wrap items-end gap-2 lg:col-span-2">
                    <button type="submit" class="btn-primary"><?= icon('filter') ?><?= te('list.filter') ?></button>
                    <?php foreach ($presets as $label => [$start, $end]): ?>
                        <a class="btn-secondary" href="<?= e($reportUrl($start, $end)) ?>"><?= te($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card-body">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-600"><?= e(t('report.period', ['from' => format_date($from), 'to' => format_date($to)])) ?></p>
                    <p class="mt-1 text-2xl font-semibold text-ink-700"><?= e(money($total['total'])) ?></p>
                    <p class="text-sm text-slate-600"><?= e(t('report.count', ['count' => $total['n']])) ?>
                        · <?= te('report.verified') ?>: <?= e(money($total['verified'])) ?>
                        · <?= te('report.pending') ?>: <?= e(money($total['pending'])) ?></p>
                    <p class="mt-1 text-xs text-slate-500"><?= te('report.note') ?></p>
                </div>
                <div class="no-print flex gap-2">
                    <button type="button" class="btn-secondary" data-print><?= icon('print') ?><?= te('common.print') ?></button>
                    <?php if ($total['n'] > 0): ?>
                        <a class="btn-secondary" href="<?= e($reportUrl($from, $to, ['export' => 'csv'])) ?>"><?= icon('download') ?><?= te('list.export') ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <h2 class="section-title"><?= icon('calendar', 'mr-2') ?><?= te('report.daily') ?></h2>
            <?php if (!$days): ?>
                <p class="text-sm text-slate-500"><?= te('report.empty') ?></p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="table-simple">
                        <thead>
                        <tr>
                            <th scope="col"><?= te('report.date') ?></th>
                            <th scope="col" class="text-right"><?= te('report.payments') ?></th>
                            <th scope="col" class="text-right"><?= te('report.verified') ?></th>
                            <th scope="col" class="text-right"><?= te('report.pending') ?></th>
                            <th scope="col" class="text-right"><?= te('report.total') ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($days as $d): ?>
                            <tr>
                                <td><a class="font-medium text-brand-700 hover:underline" href="<?= e($reportUrl($d['day'], $d['day'])) ?>"><?= e(format_date($d['day'])) ?></a></td>
                                <td class="text-right"><?= e($d['n']) ?></td>
                                <td class="text-right"><?= e(money($d['verified'])) ?></td>
                                <td class="text-right"><?= e(money($d['pending'])) ?></td>
                                <td class="text-right font-medium"><?= e(money($d['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="font-semibold">
                            <td><?= te('list.total') ?></td>
                            <td class="text-right"><?= e($total['n']) ?></td>
                            <td class="text-right"><?= e(money($total['verified'])) ?></td>
                            <td class="text-right"><?= e(money($total['pending'])) ?></td>
                            <td class="text-right"><?= e(money($total['total'])) ?></td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($payments): ?>
        <section class="card">
            <div class="card-body">
                <h2 class="section-title"><?= icon('money-bag', 'mr-2') ?><?= te('report.details') ?></h2>
                <div class="overflow-x-auto">
                    <table class="table-simple whitespace-nowrap">
                        <thead>
                        <tr>
                            <th scope="col"><?= te('report.time') ?></th>
                            <th scope="col"><?= te('list.app_no') ?></th>
                            <th scope="col"><?= te('list.name') ?></th>
                            <th scope="col"><?= te('field.department_id') ?></th>
                            <th scope="col" class="text-right"><?= te('report.amount') ?></th>
                            <th scope="col"><?= te('report.status') ?></th>
                            <th scope="col" class="no-print"><?= te('field.doc_payment') ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= e(date('h:i A', strtotime($p['created_at']))) ?></td>
                                <td><a class="text-brand-700 hover:underline" href="<?= e(url('admin/application.php?id=' . $p['id'])) ?>"><?= e($p['application_no']) ?></a></td>
                                <td><?= e($p['name_en']) ?></td>
                                <td><?= e($p['department_en']) ?></td>
                                <td class="text-right"><?= e(money($p['fee_paid'])) ?></td>
                                <td><?= payment_badge($p['payment_status']) ?></td>
                                <td class="no-print"><a class="text-brand-700 hover:underline" href="<?= e(url('admin/file.php?id=' . $p['id'] . '&type=payment')) ?>" target="_blank" rel="noopener"><?= icon('eye', 'mr-1') ?><?= te('detail.open') ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php render('layout/admin_footer'); ?>
