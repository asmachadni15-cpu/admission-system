<?php
declare(strict_types=1);

// Financial report: verified admission fee collected per day, or the fees still waiting for verification.
// /admin/report.php?from=Y-m-d&to=Y-m-d&status=verified|submitted|(empty = all)[&export=csv]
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
$today  = date('Y-m-d');
$from   = $date('from', date('Y-m-01'));
$to     = $date('to', $today);
// No status in the URL = the default (verified); an empty status = all.
$status = !array_key_exists('status', $_GET) ? 'verified' : (in_array($_GET['status'], REPORT_STATUSES, true) ? $_GET['status'] : '');
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$verified = $status === 'verified';
$all      = $status === '';

if (($_GET['export'] ?? '') === 'csv') {
    $rows = collection_payments($from, $to, $status);
    log_activity('report.export', 'payments', null, count($rows) . " rows, $status, $from to $to");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="collection-' . ($all ? 'all' : $status) . '-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [$all ? 'verified_or_submitted_at' : ($verified ? 'verified_at' : 'submitted_at'), 'application_no', 'name', 'ssc_roll', 'ssc_year', 'department', 'amount', 'payment_status', 'receipt_no'], ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_cell', [
            $r['at'], $r['application_no'], $r['name_en'], $r['ssc_roll'], $r['ssc_year'], $r['department_en'], $r['fee_paid'], $r['payment_status'], $r['receipt_no'],
        ]), ',', '"', '');
    }
    fclose($out);
    exit;
}

$total    = collection_total($from, $to, $all ? 'verified' : $status);
$waiting  = $all ? collection_total($from, $to, 'submitted') : null;
$days     = $all ? collection_days_both($from, $to) : collection_by_day($from, $to, $status);
$payments = $from === $to ? collection_payments($from, $to, $status) : [];
$reportUrl = static fn(string $f, string $t, array $extra = []): string
    => url('admin/report.php?' . http_build_query(['from' => $f, 'to' => $t, 'status' => $status] + $extra));
$presets = [
    'report.today'      => [$today, $today],
    'report.this_month' => [date('Y-m-01'), $today],
    'report.last_month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-d', strtotime('last day of last month'))],
];
$statusOptions = ['verified' => t('report.verified'), 'submitted' => t('report.pending')];   // the blank option is "All"
form_ctx(['from' => $from, 'to' => $to, 'status' => $status]);

render('layout/admin_header', ['title' => t('nav.report'), 'active' => 'report']);
?>
<div class="space-y-4">
    <form method="get" action="<?= e(url('admin/report.php')) ?>" class="card no-print">
        <div class="card-body">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <?php
                form_input('from', t('report.from'), ['type' => 'date', 'required' => false]);
                form_input('to', t('report.to'), ['type' => 'date', 'required' => false]);
                form_select('status', t('report.status'), $statusOptions, ['placeholder' => t('report.all'), 'required' => false]);
                ?>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary"><?= icon('filter') ?><?= te('list.filter') ?></button>
                </div>
            </div>
            <p class="mt-3 flex flex-wrap gap-2">
                <?php foreach ($presets as $label => [$start, $end]): ?>
                    <a class="btn-secondary" href="<?= e($reportUrl($start, $end)) ?>"><?= te($label) ?></a>
                <?php endforeach; ?>
            </p>
        </div>
    </form>

    <section class="card">
        <div class="card-body">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-600"><?= e(t($all ? 'report.period_all' : ($verified ? 'report.period' : 'report.period_pending'), ['from' => format_date($from), 'to' => format_date($to)])) ?></p>
                    <?php if ($all): ?><p class="mt-2 text-xs text-slate-500"><?= te('report.collected') ?></p><?php endif; ?>
                    <p class="<?= $all ? '' : 'mt-1 ' ?>text-2xl font-semibold text-ink-700"><?= e(money($total['total'])) ?></p>
                    <p class="text-sm text-slate-600"><?= e(t('report.count', ['count' => $total['n']])) ?></p>
                    <?php if ($all): ?>
                        <p class="mt-2 text-sm text-slate-700"><?= te('report.waiting') ?>: <strong><?= e(money($waiting['total'])) ?></strong> · <?= e(t('report.count', ['count' => $waiting['n']])) ?></p>
                    <?php endif; ?>
                    <p class="mt-1 text-xs text-slate-500"><?= te($all ? 'report.note_all' : ($verified ? 'report.note' : 'report.note_pending')) ?></p>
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
            <h2 class="section-title"><?= icon('calendar', 'mr-2') ?><?= te($verified ? 'report.daily' : ($all ? 'report.daily_all' : 'report.daily_pending')) ?></h2>
            <?php if (!$days): ?>
                <p class="text-sm text-slate-500"><?= te('report.empty') ?></p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="table-simple">
                        <thead>
                        <tr>
                            <th scope="col"><?= te('report.date') ?></th>
<?php if ($all): ?>
                            <th scope="col" class="text-right"><?= te('report.verified') ?></th>
                            <th scope="col" class="text-right"><?= te('report.pending') ?></th>
                        <?php else: ?>
                            <th scope="col" class="text-right"><?= te('report.payments') ?></th>
                            <th scope="col" class="text-right"><?= te('report.amount') ?></th>
                        <?php endif; ?>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($days as $d): ?>
                            <tr>
                                <td><a class="font-medium text-brand-700 hover:underline" href="<?= e($reportUrl($d['day'], $d['day'])) ?>"><?= e(format_date($d['day'])) ?></a></td>
<?php if ($all): ?>
                                    <td class="text-right"><?= e(money($d['vt'])) ?> <span class="text-xs text-slate-500">(<?= e($d['vn']) ?>)</span></td>
                                    <td class="text-right"><?= e(money($d['pt'])) ?> <span class="text-xs text-slate-500">(<?= e($d['pn']) ?>)</span></td>
                                <?php else: ?>
                                    <td class="text-right"><?= e($d['n']) ?></td>
                                    <td class="text-right"><?= e(money($d['total'])) ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="font-semibold">
                            <td><?= te('report.total') ?></td>
<?php if ($all): ?>
                                <td class="text-right"><?= e(money($total['total'])) ?> <span class="text-xs font-normal text-slate-500">(<?= e($total['n']) ?>)</span></td>
                                <td class="text-right"><?= e(money($waiting['total'])) ?> <span class="text-xs font-normal text-slate-500">(<?= e($waiting['n']) ?>)</span></td>
                            <?php else: ?>
                                <td class="text-right"><?= e($total['n']) ?></td>
                                <td class="text-right"><?= e(money($total['total'])) ?></td>
                            <?php endif; ?>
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
                            <th scope="col"><?= te('report.receipt_no') ?></th>
                            <?php if ($all): ?><th scope="col"><?= te('field.status') ?></th><?php endif; ?>
                            <th scope="col" class="text-right"><?= te('report.amount') ?></th>
                            <th scope="col" class="no-print"><?= te('field.doc_payment') ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= e(date('h:i A', strtotime($p['at']))) ?></td>
                                <td><a class="text-brand-700 hover:underline" href="<?= e(url('admin/application.php?id=' . $p['id'])) ?>"><?= e($p['application_no']) ?></a></td>
                                <td><?= e($p['name_en']) ?></td>
                                <td><?= e($p['department_en']) ?></td>
                                <td><?= e((string)$p['receipt_no'] !== '' ? $p['receipt_no'] : '—') ?></td>
                                <?php if ($all): ?><td><?= payment_badge($p['payment_status']) ?></td><?php endif; ?>
                                <td class="text-right"><?= e(money($p['fee_paid'])) ?></td>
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
