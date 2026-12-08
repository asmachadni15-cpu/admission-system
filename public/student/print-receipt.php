<?php
declare(strict_types=1);

// Money receipt (printable). Access rule: own application, only after the payment is verified.
// The A4 document itself is built in Phase 5.
const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/payment.php';

$id = (int)require_student()['id'];
if (receipt_for_application($id) === null) {
    flash('info', t('print.receipt_locked'));
    redirect('student/');
}

render('layout/site_header', ['title' => t('print.receipt')]);
render('partials/print_pending', ['title' => t('print.receipt')]);
render('layout/site_footer');
