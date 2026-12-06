<?php
declare(strict_types=1);

/** Key/value site settings from the `settings` table (cached per request). */
function setting(string $key, string $default = ''): string
{
    static $all = null;
    if ($all === null) {
        try {
            $all = db_query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            log_error('settings load failed: ' . $e->getMessage());
            $all = [];
        }
    }
    $v = $all[$key] ?? null;
    return ($v === null || $v === '') ? $default : (string)$v;
}

function setting_save(string $key, string $value): void
{
    db_query(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}

/** The admission session that is currently active, or null. */
function active_session(): ?array
{
    static $row = false;
    if ($row === false) {
        $row = db_row('SELECT * FROM admission_sessions WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
    }
    return $row;
}

/** True when an active session exists and today is inside its date window. */
function admission_open(): bool
{
    $s = active_session();
    if (!$s) {
        return false;
    }
    $today = date('Y-m-d');
    return $today >= $s['start_date'] && $today <= $s['end_date'];
}
