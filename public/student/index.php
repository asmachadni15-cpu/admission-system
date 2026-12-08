<?php
declare(strict_types=1);

const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admission.php';
require_once APP_PATH . '/models/application.php';
require_once APP_PATH . '/models/payment.php';

$id  = (int)require_student()['id'];   // always from the session, never from the request
$app = application_detail($id);
if ($app === null) {
    http_error(404);
}
$history = application_history($id);
$payment = payment_latest($id);
$receipt = receipt_for_application($id);

$summary = [
    'success.app_no'      => $app['application_no'],
    'admission.session'   => bn_digits($app['session_title']),
    'field.department_id' => $app['department_bn'],
    'field.shift_id'      => $app['shift_bn'],
    'field.ssc_year'      => bn_digits($app['ssc_year']),
    'field.ssc_roll'      => bn_digits($app['ssc_roll']),
    'field.ssc_board_id'  => $app['board_bn'],
    'field.mobile_no'     => bn_digits($app['mobile_no']),
];
$summaryIcons = [
    'success.app_no'      => 'id',
    'admission.session'   => 'calendar',
    'field.department_id' => 'building-alt',
    'field.shift_id'      => 'clock-time',
    'field.ssc_year'      => 'graduate',
    'field.ssc_roll'      => 'listing-box',
    'field.ssc_board_id'  => 'institution',
    'field.mobile_no'     => 'phone',
];
$documents = [
    'confirmation' => 'field.doc_confirmation',
    'transcript'   => 'field.doc_transcript',
    'payment'      => 'field.doc_payment',
];

render('layout/site_header', ['title' => t('nav.dashboard')]);
?>
<div class="mx-auto max-w-4xl space-y-6">
    <section class="card">
        <div class="card-body flex flex-col items-center gap-5 sm:flex-row sm:items-start">
            <img src="<?= e(url('student/file.php?type=photo')) ?>" alt="<?= te('field.photo') ?>" class="h-36 w-32 shrink-0 rounded-md border border-slate-200 object-cover">
            <div class="w-full grow">
                <div class="flex flex-col items-center justify-between gap-2 sm:flex-row sm:items-start">
                    <div class="text-center sm:text-left">
                        <h1 class="text-xl font-semibold text-ink-700"><?= e($app['name_bn']) ?></h1>
                        <p class="text-sm text-slate-500" lang="en"><?= e($app['name_en']) ?></p>
                    </div>
                    <?= status_badge($app['status']) ?>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm lg:grid-cols-4">
                    <?php foreach ($summary as $label => $value): ?>
                        <div><dt class="text-slate-500"><?= icon($summaryIcons[$label], 'mr-1') ?><?= te($label) ?></dt><dd class="font-medium break-words"><?= e($value) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
                <?php if (student_can_edit($app)): ?>
                    <a href="<?= e(url('student/edit.php')) ?>" class="btn-secondary mt-4"><?= icon('ui-edit') ?><?= te('edit.title') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="grid gap-6 md:grid-cols-2">
        <section class="card">
            <div class="card-body">
                <h2 class="section-title"><?= icon('history', 'mr-2') ?><?= te('dashboard.status') ?></h2>
                <p class="mb-3 text-sm text-slate-700"><?= te('status_help.' . $app['status']) ?></p>
                <?php if ((string)$app['admin_remark'] !== ''): ?>
                    <div class="alert-info mb-4">
                        <p class="font-semibold"><?= te('dashboard.remark') ?></p>
                        <p><?= e($app['admin_remark']) ?></p>
                    </div>
                <?php endif; ?>
                <ol class="space-y-4 border-l-2 border-slate-200 pl-4">
                    <?php foreach ($history as $h): ?>
                        <li>
                            <?= status_badge($h['to_status']) ?>
                            <span class="ml-2 text-xs text-slate-500"><?= e(format_date($h['created_at'])) ?></span>
                            <?php if ((string)$h['remark'] !== ''): ?>
                                <p class="mt-1 text-sm text-slate-600"><?= e($h['remark']) ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card">
                <div class="card-body">
                    <h2 class="section-title"><?= icon('download', 'mr-2') ?><?= te('dashboard.downloads') ?></h2>
                    <?php if ($payment && $payment['status'] === 'rejected' && $app['payment_status'] === 'unpaid'): ?>
                        <div class="alert-error mb-3">
                            <p><?= te('payment.rejected_notice') ?></p>
                            <?php if ((string)$payment['note'] !== ''): ?><p class="mt-1 font-medium"><?= e($payment['note']) ?></p><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <a href="<?= e(url('student/print-form.php')) ?>" class="btn-secondary w-full"><?= icon('file-document') ?><?= te('print.form') ?></a>
                    <?php if ($receipt): ?>
                        <a href="<?= e(url('student/print-receipt.php')) ?>" class="btn-secondary mt-2 w-full"><?= icon('money-bag') ?><?= te('print.receipt') ?></a>
                    <?php else: ?>
                        <span class="btn-secondary mt-2 w-full opacity-50" aria-disabled="true"><?= icon('money-bag') ?><?= te('print.receipt') ?></span>
                        <p class="hint"><?= te('print.receipt_locked') ?></p>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card">
                <div class="card-body">
                    <h2 class="section-title"><?= icon('files-stack', 'mr-2') ?><?= te('dashboard.documents') ?></h2>
                    <ul class="space-y-2 text-sm">
                        <?php foreach ($documents as $type => $label): ?>
                            <?php if ((string)$app[ADMISSION_FILE_COLUMNS[$type]] !== ''): ?>
                                <li><a class="text-brand-700 hover:underline" href="<?= e(url('student/file.php?type=' . $type)) ?>" target="_blank" rel="noopener"><?= icon('file-document', 'mr-1') ?><?= te($label) ?></a></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        </div>
    </div>
</div>
<?php render('layout/site_footer'); ?>
