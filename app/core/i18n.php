<?php
declare(strict_types=1);

/** Load app/lang/{code}.php ('bn' for public/student, 'en' for admin). */
function lang_load(string $code): void
{
    $file = APP_PATH . '/lang/' . $code . '.php';
    $GLOBALS['__lang'] = is_file($file) ? require $file : [];
    $GLOBALS['__lang_code'] = $code;
}

function lang_code(): string
{
    return (string)($GLOBALS['__lang_code'] ?? 'bn');
}

/**
 * Translate a key. Placeholders use :name — t('auth.locked', ['minutes' => 15]).
 * Falls back to $default, then to the key itself.
 */
function t(string $key, array $replace = [], ?string $default = null): string
{
    $text = $GLOBALS['__lang'][$key] ?? $default ?? $key;
    $pairs = [];
    foreach ($replace as $name => $value) {
        $pairs[':' . $name] = (string)$value;
    }
    // strtr matches the longest placeholder first, so ":page" never eats part of ":pages".
    return $pairs ? strtr($text, $pairs) : $text;
}

/** Translated text, HTML-escaped. */
function te(string $key, array $replace = []): string
{
    return e(t($key, $replace));
}

/** Pick the _bn or _en column of a DB row according to the current language. */
function localized(array $row, string $field): string
{
    $col = $field . '_' . lang_code();
    return (string)($row[$col] ?? $row[$field . '_en'] ?? '');
}
