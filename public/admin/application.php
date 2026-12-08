<?php
declare(strict_types=1);

// Application detail + the three admin actions: change status, review payment, new security key.
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admission.php';
require_once APP_PATH . '/models/application.php';
require_once APP_PATH . '/models/payment.php';

$admin = require_admin();
$id    = (int)filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$app   = $id > 0 ? application_detail($id) : null;
if ($app === null) {
    http_error(404);
}

if (is_post()) {
    csrf_guard();
    switch (post('action')) {
        case 'status':
            $status = post('status');
            $remark = post('remark');
            if (!in_array($status, APPLICATION_STATUSES, true)) {
                http_error(400);
            }
            if (mb_strlen($remark) > 500) {
                flash('error', t('validation.max', ['label' => t('field.remark'), 'max' => 500]));
                break;
            }
            $result = change_application_status($id, post('expected'), $status, $remark, (int)$admin['id']);
            flash($result === 'ok' ? 'success' : 'error', t('action.status_' . $result));
            break;

        case 'verify':
        case 'reject':
            $verify = post('action') === 'verify';
            $note   = $verify ? '' : post('note');
            if (!$verify && ($note === '' || mb_strlen($note) > 255)) {
                flash('error', t('action.note_required'));
                break;
            }
            if (review_payment($id, (int)post('payment_id'), $verify, $note, (int)$admin['id'])) {
                flash('success', t($verify ? 'action.verified_ok' : 'action.rejected_ok'));
            } else {
                flash('error', t('action.payment_stale'));
            }
            break;

        case 'key':
            $key = regenerate_security_key($id);
            if ($key !== null) {
                $_SESSION['issued_key'] = ['id' => $id, 'key' => $key];
            }
            break;

        default:
            http_error(400);
    }
    redirect('admin/application.php?id=' . $id);
}

// A freshly generated key is shown exactly once.
$issued = $_SESSION['issued_key'] ?? null;
unset($_SESSION['issued_key']);
$newKey = is_array($issued) && $issued['id'] === $id ? $issued['key'] : null;

$history  = application_history($id);
$payments = payments_for_application($id);
$statuses = [];
foreach (APPLICATION_STATUSES as $s) {
    $statuses[$s] = t('status.' . $s);
}

$personal = [
    'field.name_en'           => $app['name_en'],
    'field.name_bn'           => $app['name_bn'],
    'field.father_name_en'    => $app['father_name_en'],
    'field.father_name_bn'    => $app['father_name_bn'],
    'field.mother_name_en'    => $app['mother_name_en'],
    'field.mother_name_bn'    => $app['mother_name_bn'],
    'field.date_of_birth'     => format_date($app['date_of_birth']),
    'field.gender'            => t('gender.' . $app['gender']),
    'field.mobile_no'         => $app['mobile_no'],
    'field.email'             => (string)$app['email'] !== '' ? $app['email'] : '—',
    'field.present_address'   => $app['present_address'],
    'field.permanent_address' => $app['permanent_address'],
];
$academic = [
    'field.ssc_roll'      => $app['ssc_roll'],
    'field.ssc_year'      => $app['ssc_year'],
    'field.ssc_reg_no'    => $app['ssc_reg_no'],
    'field.ssc_board_id'  => $app['board_en'],
    'field.ssc_group'     => (string)$app['ssc_group'] !== '' ? t('group.' . $app['ssc_group']) : '—',
    'field.ssc_gpa'       => $app['ssc_gpa'] ?? '—',
    'field.department_id' => $app['department_en'],
    'field.shift_id'      => $app['shift_en'],
    'detail.session'      => $app['session_title'],
    'detail.applied'      => format_date($app['created_at'], true),
];
$documents = [
    'confirmation' => 'field.doc_confirmation',
    'transcript'   => 'field.doc_transcript',
    'payment'      => 'field.doc_payment',
];
$fileUrl = static fn(string $type): string => url('admin/file.php?id=' . $id . '&type=' . $type);
$action  = url('admin/application.php?id=' . $id);

$definitions = static function (array $items): void {
    echo '<dl class="grid gap-3 text-sm sm:grid-cols-2">';
    foreach ($items as $label => $value) {
        echo '<div><dt class="text-slate-500">', te($label), '</dt><dd class="font-medium break-words">', e($value), '</dd></div>';
    }
    echo '</dl>';
};

render('layout/admin_header', ['title' => t('detail.title', ['no' => $app['application_no']]), 'active' => 'applications']);
?>
<div class="space-y-4">
    <?php if ($newKey !== null): ?>
        <div class="alert-warning" role="alert">
            <p class="font-medium"><?= te('action.key_new') ?></p>
            <p class="mt-2 flex flex-wrap items-center gap-3">
                <span id="new-key" class="select-all font-mono text-2xl font-bold tracking-widest text-ink-900"><?= e(format_security_key($newKey)) ?></span>
                <button type="button" class="btn-secondary" data-copy="#new-key" data-copied="<?= te('action.copied') ?>"><?= icon('ui-copy') ?><?= te('action.copy') ?></button>
            </p>
        </div>
    <?php endif; ?>

    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= e(url('admin/applications.php')) ?>" class="btn-secondary"><?= icon('arrow-left') ?><?= te('common.back') ?></a>
        <?= status_badge($app['status']) ?>
        <?= payment_badge($app['payment_status']) ?>
        <span class="ml-auto flex flex-wrap gap-2">
            <a href="<?= e(url('admin/print-form.php?id=' . $id)) ?>" class="btn-secondary"><?= icon('file-document') ?><?= te('print.form') ?></a>
            <?php if ($app['payment_status'] === 'verified'): ?>
                <a href="<?= e(url('admin/print-receipt.php?id=' . $id)) ?>" class="btn-secondary"><?= icon('money-bag') ?><?= te('print.receipt') ?></a>
            <?php endif; ?>
        </span>
    </div>

    <div class="grid items-start gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <section class="card"><div class="card-body">
                <h2 class="section-title"><?= icon('user-alt-3', 'mr-2') ?><?= te('detail.personal') ?></h2>
                <div class="flex flex-col gap-5 sm:flex-row">
                    <a href="<?= e($fileUrl('photo')) ?>" target="_blank" rel="noopener" class="shrink-0">
                        <img src="<?= e($fileUrl('photo')) ?>" alt="<?= te('field.photo') ?>" class="h-36 w-32 rounded-md border border-slate-200 object-cover">
                    </a>
                    <div class="grow"><?php $definitions($personal); ?></div>
                </div>
            </div></section>

            <section class="card"><div class="card-body">
                <h2 class="section-title"><?= icon('graduate', 'mr-2') ?><?= te('detail.academic') ?></h2>
                <?php $definitions($academic); ?>
            </div></section>

            <section class="card"><div class="card-body">
                <h2 class="section-title"><?= icon('files-stack', 'mr-2') ?><?= te('detail.documents') ?></h2>
                <ul class="grid gap-4 sm:grid-cols-3">
                    <?php foreach ($documents as $type => $label): ?>
                        <?php $path = (string)$app[ADMISSION_FILE_COLUMNS[$type]]; ?>
                        <li class="rounded-md border border-slate-200 p-3 text-sm">
                            <p class="mb-2 font-medium"><?= te($label) ?></p>
                            <?php if ($path === ''): ?>
                                <p class="text-slate-500"><?= te('detail.missing') ?></p>
                            <?php else: ?>
                                <?php if (!str_ends_with($path, '.pdf')): ?>
                                    <img src="<?= e($fileUrl($type)) ?>" alt="" class="mb-2 h-32 w-full rounded object-cover">
                                <?php endif; ?>
                                <a class="text-brand-700 hover:underline" href="<?= e($fileUrl($type)) ?>" target="_blank" rel="noopener"><?= icon('external-link', 'mr-1') ?><?= te('detail.open') ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div></section>

            <section class="card"><div class="card-body">
                <h2 class="section-title"><?= icon('history', 'mr-2') ?><?= te('detail.history') ?></h2>
                <ol class="space-y-4 border-l-2 border-slate-200 pl-4">
                    <?php foreach ($history as $h): ?>
                        <li class="text-sm">
                            <?php if ($h['from_status'] !== null && $h['from_status'] !== $h['to_status']): ?>
                                <?= status_badge($h['from_status']) ?> →
                            <?php endif; ?>
                            <?= status_badge($h['to_status']) ?>
                            <span class="ml-2 text-xs text-slate-500">
                                <?= e(format_date($h['created_at'], true)) ?>
                                · <?= e($h['admin_name'] !== null ? t('detail.by', ['name' => $h['admin_name']]) : t('detail.by_applicant')) ?>
                            </span>
                            <?php if ((string)$h['remark'] !== ''): ?>
                                <p class="mt-1 text-slate-600"><?= e($h['remark']) ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div></section>
        </div>

        <div class="space-y-4">
            <section class="card"><div class="card-body">
                <h2 class="section-title"><?= icon('refresh', 'mr-2') ?><?= te('action.status_title') ?></h2>
                <?php if ($app['payment_status'] !== 'verified'): ?>
                    <p class="alert-warning mb-3"><?= te('action.unpaid_warning') ?></p>
                <?php endif; ?>
                <form method="post" action="<?= e($action) ?>" class="space-y-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="expected" value="<?= e($app['status']) ?>">
                    <?php
                    form_ctx(['status' => $app['status'], 'remark' => '']);
                    form_select('status', t('field.status'), $statuses);
                    form_textarea('remark', t('field.remark'), ['required' => false, 'rows' => 3, 'attrs' => ['maxlength' => 500]]);
                    ?>
                    <button type="submit" class="btn-primary w-full"><?= icon('check-circled') ?><?= te('action.status_save') ?></button>
                </form>
            </div></section>

            <section class="card"><div class="card-body">
                <h2 class="section-title"><?= icon('bank-alt', 'mr-2') ?><?= te('action.payment_title') ?></h2>
                <p class="mb-3 text-sm"><?= te('action.fee') ?>: <strong><?= e(money($app['fee_amount'])) ?></strong></p>
                <?php if (!$payments): ?>
                    <p class="text-sm text-slate-500"><?= te('action.no_payment') ?></p>
                <?php endif; ?>
                <?php foreach ($payments as $p): ?>
                    <div class="mb-3 rounded-md border border-slate-200 p-3 text-sm">
                        <?php
                        $rows = [
                            'field.method'         => t('method.' . $p['method'], [], $p['method']),
                            'field.status'         => t('payment_record.' . $p['status']),
                        ];
                        // Only older records have these; a bank receipt upload does not collect them.
                        foreach (['transaction_id' => $p['transaction_id'], 'sender_number' => $p['sender_number'], 'paid_on' => format_date($p['paid_on'])] as $field => $value) {
                            if ((string)$value !== '') {
                                $rows['field.' . $field] = $value;
                            }
                        }
                        if ($p['receipt_no'] !== null) {
                            $rows['action.receipt_no'] = $p['receipt_no'];
                        }
                        if ($p['reviewer'] !== null) {
                            $rows['action.reviewed_by'] = $p['reviewer'] . ', ' . format_date($p['verified_at'], true);
                        }
                        if ((string)$p['note'] !== '') {
                            $rows['field.note'] = $p['note'];
                        }
                        $definitions($rows);
                        ?>
                        <?php if ((string)$p['proof_path'] !== ''): ?>
                            <a class="mt-3 inline-block text-brand-700 hover:underline" href="<?= e($fileUrl('payment')) ?>" target="_blank" rel="noopener"><?= icon('eye', 'mr-1') ?><?= te('action.view_receipt') ?></a>
                        <?php endif; ?>
                        <?php if ($p['status'] === 'submitted' || ($p['status'] === 'rejected' && $app['payment_status'] === 'unpaid')): ?>
                            <form method="post" action="<?= e($action) ?>" data-confirm="<?= te('action.verify_confirm') ?>" class="mt-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="verify">
                                <input type="hidden" name="payment_id" value="<?= e($p['id']) ?>">
                                <button type="submit" class="btn-primary w-full"><?= icon('check-circled') ?><?= te('action.verify') ?></button>
                            </form>
                            <?php if ($p['status'] === 'submitted'): ?>
                            <form method="post" action="<?= e($action) ?>" data-confirm="<?= te('action.reject_confirm') ?>" class="mt-3 space-y-2 border-t border-slate-200 pt-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="payment_id" value="<?= e($p['id']) ?>">
                                <?php
                                form_ctx(['note' => '']);
                                form_input('note', t('field.note'), ['attrs' => ['maxlength' => 255, 'required' => 'required']]);
                                ?>
                                <button type="submit" class="btn-danger w-full"><?= icon('close-circled') ?><?= te('action.reject') ?></button>
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div></section>

            <section class="card"><div class="card-body">
                <h2 class="section-title"><?= icon('key', 'mr-2') ?><?= te('action.key_title') ?></h2>
                <p class="mb-3 text-sm text-slate-600"><?= e(t('action.key_issued', ['date' => format_date($app['key_issued_at'], true)])) ?></p>
                <form method="post" action="<?= e($action) ?>" data-confirm="<?= te('action.key_confirm') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="key">
                    <button type="submit" class="btn-secondary w-full"><?= icon('key') ?><?= te('action.key_button') ?></button>
                </form>
            </div></section>
        </div>
    </div>
</div>
<?php render('layout/admin_footer'); ?>
