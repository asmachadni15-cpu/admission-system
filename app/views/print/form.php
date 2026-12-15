<?php
/**
 * Admission form (A4, Bangla). Digits are converted explicitly so the admin copy is identical.
 *
 * @var array  $app      from application_detail()
 * @var string $photoUrl access-checked photo URL for the viewer
 * @var array  $toolbar  see layout/print_header
 */
$date = static fn(?string $d): string => $d ? bn_digits(date('d/m/Y', strtotime($d))) : '';
$dash = static fn(mixed $v): string => (string)$v !== '' ? (string)$v : '—';

// section heading => rows of [label, value]; a row may hold two pairs side by side
$sections = [
    'admission.sec_personal' => [
        [['field.name_bn', $app['name_bn']]],
        [['field.name_en', $app['name_en']]],
        [['field.father_name_bn', $app['father_name_bn']]],
        [['field.father_name_en', $app['father_name_en']]],
        [['field.mother_name_bn', $app['mother_name_bn']]],
        [['field.mother_name_en', $app['mother_name_en']]],
        [['field.date_of_birth', $date($app['date_of_birth'])], ['field.gender', t('gender.' . $app['gender'])]],
        [['field.mobile_no', bn_digits($app['mobile_no'])]],
        [['doc.email', $dash($app['email'])]],
    ],
    'admission.sec_address' => [
        [['field.present_address', $app['present_address']]],
        [['field.permanent_address', $app['permanent_address']]],
    ],
    'admission.sec_ssc' => [
        [['field.ssc_roll', bn_digits($app['ssc_roll'])], ['field.ssc_reg_no', bn_digits($app['ssc_reg_no'])]],
        [['field.ssc_board_id', $app['board_bn']], ['field.ssc_year', bn_digits($app['ssc_year'])]],
        [['field.ssc_group', (string)$app['ssc_group'] !== '' ? t('group.' . $app['ssc_group']) : '—'],
         ['field.ssc_gpa', $dash(bn_digits($app['ssc_gpa']))]],
    ],
];

render('layout/print_header', ['title' => $app['application_no'], 'heading' => t('doc.form_title'), 'toolbar' => $toolbar]);
?>
    <div class="mb-2 flex items-start justify-between gap-4">
        <dl class="space-y-1">
            <div><dt class="inline text-slate-600"><?= te('success.app_no') ?>:</dt> <dd class="inline text-base font-bold"><?= e($app['application_no']) ?></dd></div>
            <div><dt class="inline text-slate-600"><?= te('admission.session') ?>:</dt> <dd class="inline font-semibold"><?= e(bn_digits($app['session_title'])) ?></dd></div>
            <div><dt class="inline text-slate-600"><?= te('doc.applied_on') ?>:</dt> <dd class="inline font-semibold"><?= e($date($app['created_at'])) ?></dd></div>
            <div><dt class="inline text-slate-600"><?= te('doc.app_status') ?>:</dt> <dd class="inline font-bold"><?= te('status.' . $app['status']) ?></dd></div>
            <div class="pt-3 text-base"><dt class="inline text-slate-600"><?= te('field.department_id') ?>:</dt> <dd class="inline font-bold text-ink-700"><?= e($app['department_bn']) ?></dd></div>
            <div class="text-base"><dt class="inline text-slate-600"><?= te('field.shift_id') ?>:</dt> <dd class="inline font-bold text-ink-700"><?= e($app['shift_bn']) ?></dd></div>
        </dl>
        <img src="<?= e($photoUrl) ?>" alt="<?= te('field.photo') ?>" class="h-[40mm] w-[32mm] shrink-0 border border-slate-400 object-cover">
    </div>

    <?php foreach ($sections as $heading => $rows): ?>
        <h2 class="doc-heading"><?= te($heading) ?></h2>
        <table class="doc-table">
            <colgroup><col class="w-[27%]"><col class="w-[28%]"><col class="w-[19%]"><col class="w-[26%]"></colgroup>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($row as [$label, $value]): ?>
                        <th scope="row"><?= te($label) ?></th>
                        <td<?= count($row) === 1 ? ' colspan="3"' : '' ?>><?= e($value) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endforeach; ?>

    <p class="mt-3 break-inside-avoid"><?= te('admission.declaration') ?></p>

    <div class="mt-10 grid break-inside-avoid grid-cols-3 gap-6 text-center">
        <p class="signature-line"><?= te('doc.sign_student') ?></p>
        <p class="signature-line"><?= te('doc.sign_guardian') ?></p>
        <p class="signature-line"><?= te('doc.sign_office') ?></p>
    </div>
<?php render('layout/print_footer'); ?>
