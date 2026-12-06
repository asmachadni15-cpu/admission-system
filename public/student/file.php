<?php
declare(strict_types=1);

// Streams one of the logged-in student's OWN uploaded files: /student/file.php?type=photo|confirmation|transcript|payment
const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admission.php';

$student = require_student();
$column  = ADMISSION_FILE_COLUMNS[$_GET['type'] ?? 'photo'] ?? null;
if ($column === null) {
    http_error(404);
}
serve_upload($student[$column] ?? null);
