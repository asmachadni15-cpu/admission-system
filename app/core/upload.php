<?php
declare(strict_types=1);

/**
 * Validate and store an uploaded image under storage/uploads/{subdir}/ (outside the web root).
 * Returns the path relative to the uploads dir, e.g. "photos/ab12….jpg".
 * Throws RuntimeException with a lang key (upload.*) as the message when the file is rejected.
 */
function save_image(array $file, string $subdir = 'photos', ?int $maxKb = null): string
{
    $maxKb ??= (int)config('upload.photo_max_kb', 300);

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
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('upload.bad_type');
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

/** Absolute path of a stored upload, or null if the relative path is unsafe/missing. */
function upload_path(string $relative): ?string
{
    if (!preg_match('#^[a-z0-9_-]+/[a-f0-9]{32}\.(jpg|png)$#i', $relative)) {
        return null;
    }
    $full = rtrim((string)config('upload.dir'), '/\\') . '/' . $relative;
    return is_file($full) ? $full : null;
}
