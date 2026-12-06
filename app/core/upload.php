<?php
declare(strict_types=1);

/**
 * Validate and store an uploaded file under storage/uploads/{subdir}/ (outside the web root).
 * Returns the path relative to the uploads dir, e.g. "docs/ab12….pdf".
 * $allowPdf: also accept PDF (checked by real MIME type + %PDF header, never by file name).
 * Throws RuntimeException with a lang key (upload.*) as the message when the file is rejected.
 */
function save_upload(array $file, string $subdir, int $maxKb, bool $allowPdf = false): string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('upload.required');
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('upload.too_large');
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) {
        throw new RuntimeException('upload.failed');
    }
    if ((int)$file['size'] > $maxKb * 1024) {
        throw new RuntimeException('upload.too_large');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if ($ext !== null) {
        if (@getimagesize($file['tmp_name']) === false) {
            $ext = null;
        }
    } elseif ($allowPdf && $mime === 'application/pdf') {
        $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
        $ext = str_starts_with($head, '%PDF-') ? 'pdf' : null;
    }
    if ($ext === null) {
        throw new RuntimeException($allowPdf ? 'upload.bad_type_pdf' : 'upload.bad_type');
    }

    $subdir = preg_replace('/[^a-z0-9_-]/i', '', $subdir);
    $dir = rtrim((string)config('upload.dir'), '/\\') . '/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('upload.failed');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('upload.failed');
    }
    return $subdir . '/' . $name;
}

/** Passport photo (JPG/PNG, small). */
function save_image(array $file, string $subdir = 'photos', ?int $maxKb = null): string
{
    return save_upload($file, $subdir, $maxKb ?? (int)config('upload.photo_max_kb', 300), false);
}

/** Delete stored uploads (cleanup after a failed submission). Ignores nulls/unsafe paths. */
function delete_uploads(array $relativePaths): void
{
    foreach ($relativePaths as $rel) {
        $full = is_string($rel) ? upload_path($rel) : null;
        if ($full !== null) {
            @unlink($full);
        }
    }
}

/** Absolute path of a stored upload, or null if the relative path is unsafe/missing. */
function upload_path(string $relative): ?string
{
    if (!preg_match('#^[a-z0-9_-]+/[a-f0-9]{32}\.(jpg|png|pdf)$#i', $relative)) {
        return null;
    }
    $full = rtrim((string)config('upload.dir'), '/\\') . '/' . $relative;
    return is_file($full) ? $full : null;
}

/**
 * Stream a stored upload to the browser (private cache) and stop. 404 if missing/unsafe.
 * Callers MUST have authorised the request first.
 */
function serve_upload(?string $relative): never
{
    $full = $relative ? upload_path($relative) : null;
    if ($full === null) {
        http_error(404);
    }
    $ext  = strtolower(pathinfo($full, PATHINFO_EXTENSION));
    $type = ['png' => 'image/png', 'pdf' => 'application/pdf'][$ext] ?? 'image/jpeg';
    header('Content-Type: ' . $type);
    header('Content-Disposition: inline; filename="document.' . $ext . '"');
    header('Content-Length: ' . filesize($full));
    header('Cache-Control: private, max-age=3600');
    header_remove('Pragma');
    header_remove('Expires');
    readfile($full);
    exit;
}
