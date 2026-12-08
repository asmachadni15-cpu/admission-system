<?php
declare(strict_types=1);

// Admission form (printable). Access rule: logged-in student, own application only.
const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';

$app = application_detail((int)require_student()['id']);   // id from the session only
if ($app === null) {
    http_error(404);
}

render('print/form', [
    'app'      => $app,
    'photoUrl' => url('student/file.php?type=photo'),
    'toolbar'  => ['back' => url('student/'), 'backLabel' => t('common.back'), 'printLabel' => t('common.print'), 'lang' => 'bn'],
]);
