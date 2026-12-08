<?php
declare(strict_types=1);

// Money receipt (printable). Access rule: own application, only after the payment is verified.
const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';
require_once APP_PATH . '/models/payment.php';

$id      = (int)require_student()['id'];
$receipt = receipt_for_application($id);
if ($receipt === null) {
    flash('info', t('print.receipt_locked'));
    redirect('student/');
}

render('print/receipt', [
    'app'     => application_detail($id),
    'receipt' => $receipt,
    'toolbar' => ['back' => url('student/'), 'backLabel' => t('common.back'), 'printLabel' => t('common.print'), 'lang' => 'bn'],
]);
