<?php
declare(strict_types=1);

/** Append a line to storage/logs/app-YYYY-MM.log. Never throws. */
function log_error(string $message): void
{
    $dir = STORAGE_PATH . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = sprintf("[%s] %s %s\n", date('Y-m-d H:i:s'), client_ip(), $message);
    @file_put_contents($dir . '/app-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX);
}
