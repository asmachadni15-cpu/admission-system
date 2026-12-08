<?php
declare(strict_types=1);

// Admission form of any applicant: /admin/print-form.php?id=123
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';

require_admin();
$id  = (int)filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$app = $id > 0 ? application_detail($id) : null;
if ($app === null) {
    http_error(404);
}

// Toolbar labels in English, then switch: the document itself is Bangla.
$toolbar = ['back' => url('admin/application.php?id=' . $id), 'backLabel' => t('common.back'), 'printLabel' => t('common.print'), 'lang' => 'en'];
lang_load('bn');

render('print/form', [
    'app'      => $app,
    'photoUrl' => url('admin/file.php?id=' . $id . '&type=photo'),
    'toolbar'  => $toolbar,
]);
