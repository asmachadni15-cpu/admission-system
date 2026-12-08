<?php
declare(strict_types=1);

const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';
require_once APP_PATH . '/models/payment.php';

$id  = (int)require_student()['id'];
$app = application_detail($id);
if ($app === null) {
    http_error(404);
}

$values = [];
$errors = [];

if (is_post()) {
    csrf_guard();
    [$errors, $clean] = validate_payment($_POST);
    $values = $_POST;
    if (!$errors) {
        try {
            $ok = submit_payment($id, $clean);
            flash($ok ? 'success' : 'error', t($ok ? 'payment.submitted_ok' : 'payment.not_allowed'));
            redirect('student/payment.php');
        } catch (DuplicateTransactionException $e) {
            $errors['transaction_id'] = t('payment.duplicate_txn');
        }
    }
}

$payment = payment_latest($id);
$methods = [];
foreach (PAYMENT_METHODS as $m) {
    $methods[$m] = t('method.' . $m);
}
form_ctx($values, $errors);

render('layout/site_header', ['title' => t('payment.title')]);
?>
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-ink-700"><?= te('payment.title') ?></h1>
        <a href="<?= e(url('student/')) ?>" class="btn-secondary"><?= te('common.back') ?></a>
    </div>

    <section class="card">
        <div class="card-body flex items-center justify-between gap-3 text-sm">
            <span><?= te('payment.fee') ?>: <strong class="text-lg"><?= e(money($app['fee_amount'])) ?></strong></span>
            <?= payment_badge($app['payment_status']) ?>
        </div>
    </section>

    <?php if ($payment): ?>
        <section class="card">
            <div class="card-body">
                <h2 class="section-title"><?= te('payment.last') ?></h2>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-slate-500"><?= te('field.method') ?></dt><dd class="font-medium"><?= e(t('method.' . $payment['method'], [], $payment['method'])) ?></dd></div>
                    <div><dt class="text-slate-500"><?= te('field.transaction_id') ?></dt><dd class="font-medium break-all"><?= e($payment['transaction_id']) ?></dd></div>
                    <?php if ((string)$payment['sender_number'] !== ''): ?>
                        <div><dt class="text-slate-500"><?= te('field.sender_number') ?></dt><dd class="font-medium"><?= e(bn_digits($payment['sender_number'])) ?></dd></div>
                    <?php endif; ?>
                    <div><dt class="text-slate-500"><?= te('field.paid_on') ?></dt><dd class="font-medium"><?= e(format_date($payment['paid_on'])) ?></dd></div>
                    <div><dt class="text-slate-500"><?= te('payment.amount') ?></dt><dd class="font-medium"><?= e(money($payment['amount'])) ?></dd></div>
                </dl>
                <?php if ($payment['status'] === 'rejected'): ?>
                    <div class="alert-error mt-4">
                        <p><?= te('payment.rejected_notice') ?></p>
                        <?php if ((string)$payment['note'] !== ''): ?><p class="mt-1 font-medium"><?= e($payment['note']) ?></p><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ((string)$app['doc_payment_path'] !== ''): ?>
        <section class="card">
            <div class="card-body">
                <h2 class="section-title"><?= te('field.doc_payment') ?></h2>
                <a href="<?= e(url('student/file.php?type=payment')) ?>" target="_blank" rel="noopener">
                    <img src="<?= e(url('student/file.php?type=payment')) ?>" alt="<?= te('field.doc_payment') ?>" class="max-h-72 rounded-md border border-slate-200">
                </a>
            </div>
        </section>
    <?php endif; ?>

    <?php if (payment_can_submit($app)): ?>
        <section class="card">
            <div class="card-body">
                <h2 class="section-title"><?= te('payment.submit_cta') ?></h2>
                <p class="mb-4 text-sm text-slate-600"><?= te('payment.help') ?></p>
                <form method="post" action="<?= e(url('student/payment.php')) ?>" novalidate class="space-y-4">
                    <?= csrf_field() ?>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <?php
                        form_select('method', t('field.method'), $methods);
                        form_input('transaction_id', t('field.transaction_id'), ['attrs' => ['maxlength' => 60, 'autocomplete' => 'off', 'autocapitalize' => 'characters']]);
                        form_input('sender_number', t('field.sender_number'), ['type' => 'tel', 'required' => false, 'hint' => t('payment.sender_hint'), 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 11]]);
                        form_input('paid_on', t('field.paid_on'), ['type' => 'date', 'attrs' => ['max' => date('Y-m-d')]]);
                        ?>
                    </div>
                    <button type="submit" class="btn-primary w-full sm:w-auto"><?= te('common.submit') ?></button>
                </form>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php render('layout/site_footer'); ?>
