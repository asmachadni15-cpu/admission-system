<?php
declare(strict_types=1);

// Streams an applicant's uploaded file to a logged-in admin: /admin/file.php?id=123&type=photo|confirmation|transcript|payment
const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';
require_once APP_PATH . '/models/admission.php';

require_admin();
$id     = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$column = ADMISSION_FILE_COLUMNS[$_GET['type'] ?? 'photo'] ?? null;
if (!$id || $column === null) {
    http_error(404);
}
// $column comes from a fixed whitelist, never from user input directly.
$row = db_row("SELECT `$column` AS path FROM applications WHERE id = ? AND deleted_at IS NULL", [$id]);
serve_upload($row['path'] ?? null);
