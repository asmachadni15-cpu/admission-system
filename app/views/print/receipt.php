<?php
/**
 * Money receipt (A4, Bangla). Digits are converted explicitly so the admin copy is identical.
 *
 * @var array $app     from application_detail()
 * @var array $receipt from receipt_for_application()
 * @var array $toolbar see layout/print_header
 */
$date = static fn(?string $d): string => $d ? bn_digits(date('d/m/Y', strtotime($d))) : '';
$amount = (float)$receipt['amount'];
$taka = t('common.money', ['amount' => bn_digits(number_format($amount, floor($amount) === $amount ? 0 : 2))]);

$student = [
    'success.name'          => $app['name_bn'],
    'field.father_name_bn'  => $app['father_name_bn'],
    'success.app_no'        => $app['application_no'],
    'field.ssc_roll'        => bn_digits($app['ssc_roll']) . ' (' . bn_digits($app['ssc_year']) . ')',
    'field.department_id'   => $app['department_bn'],
    'field.shift_id'        => $app['shift_bn'],
    'admission.session'     => bn_digits($app['session_title']),
];
$payment = [
    'field.method'         => t('method.' . $receipt['method'], [], $receipt['method']),
    'field.transaction_id' => (string)$receipt['transaction_id'],
    'field.paid_on'        => $date($receipt['paid_on']),
    'doc.collected_by'     => (string)$receipt['collected_by'] !== '' ? $receipt['collected_by'] : '—',
];

$payment = array_filter($payment, static fn(?string $v): bool => (string)$v !== '');

render('layout/print_header', ['title' => $receipt['receipt_no'], 'heading' => t('print.receipt'), 'toolbar' => $toolbar]);
?>
    <div class="mb-3 flex flex-wrap justify-between gap-2">
        <p><span class="text-slate-600"><?= te('doc.receipt_no') ?>:</span> <strong class="text-base"><?= e($receipt['receipt_no']) ?></strong></p>
        <p><span class="text-slate-600"><?= te('doc.issued_on') ?>:</span> <strong><?= e($date($receipt['issued_at'])) ?></strong></p>
    </div>

    <table class="doc-table">
        <colgroup><col class="w-[32%]"><col></colgroup>
        <?php foreach ($student as $label => $value): ?>
            <tr><th scope="row"><?= te($label) ?></th><td><?= e($value) ?></td></tr>
        <?php endforeach; ?>
    </table>

    <table class="doc-table mt-4">
        <colgroup><col class="w-[68%]"><col></colgroup>
        <tr><th scope="col"><?= te('doc.description') ?></th><th scope="col" class="text-right"><?= te('payment.amount') ?></th></tr>
        <tr><td><?= te('payment.fee') ?></td><td class="text-right"><?= e($taka) ?></td></tr>
        <tr class="text-base font-bold"><td class="text-right"><?= te('doc.total') ?></td><td class="text-right"><?= e($taka) ?></td></tr>
    </table>

    <h2 class="doc-heading"><?= te('doc.payment_info') ?></h2>
    <table class="doc-table">
        <colgroup><col class="w-[32%]"><col></colgroup>
        <?php foreach ($payment as $label => $value): ?>
            <tr><th scope="row"><?= te($label) ?></th><td><?= e($value) ?></td></tr>
        <?php endforeach; ?>
    </table>

    <div class="mt-16 grid break-inside-avoid grid-cols-2 gap-16 text-center">
        <p class="signature-line"><?= te('doc.sign_student') ?></p>
        <p class="signature-line"><?= te('doc.sign_collector') ?></p>
    </div>
<?php render('layout/print_footer'); ?>
