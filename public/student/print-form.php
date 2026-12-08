<?php
declare(strict_types=1);

// Admission form (printable). Access rule: logged-in student, own application only.
// The A4 document itself is built in Phase 5.
const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';

require_student();

render('layout/site_header', ['title' => t('print.form')]);
render('partials/print_pending', ['title' => t('print.form')]);
render('layout/site_footer');
