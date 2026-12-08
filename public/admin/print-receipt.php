<?php
declare(strict_types=1);

// Money receipt of any applicant with a verified payment: /admin/print-receipt.php?id=123 (application id)
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';
require_once APP_PATH . '/models/payment.php';

require_admin();
$id  = (int)filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$app = $id > 0 ? application_detail($id) : null;
if ($app === null) {
    http_error(404);
}
$receipt = receipt_for_application($id);
if ($receipt === null) {
    flash('info', t('print.receipt_locked'));
    redirect('admin/application.php?id=' . $id);
}

$toolbar = ['back' => url('admin/application.php?id=' . $id), 'backLabel' => t('common.back'), 'printLabel' => t('common.print'), 'lang' => 'en'];
lang_load('bn');

render('print/receipt', ['app' => $app, 'receipt' => $receipt, 'toolbar' => $toolbar]);
