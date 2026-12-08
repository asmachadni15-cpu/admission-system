<?php
declare(strict_types=1);

/**
 * Tiny form rendering helpers (labels, inputs, errors) so views stay short and consistent.
 * Call form_ctx($values, $errors) once, then form_input()/form_select()/form_textarea().
 */

/** Get/set the form context: submitted values and validation errors. */
function form_ctx(?array $values = null, ?array $errors = null): array
{
    static $ctx = ['values' => [], 'errors' => []];
    if ($values !== null) {
        $ctx['values'] = $values;
    }
    if ($errors !== null) {
        $ctx['errors'] = $errors;
    }
    return $ctx;
}

function form_value(string $name): string
{
    $v = form_ctx()['values'][$name] ?? '';
    return is_string($v) ? $v : '';
}

function form_error(string $name): string
{
    return form_ctx()['errors'][$name] ?? '';
}

/** Common wrapper: label + control + hint + error. $control receives the shared attribute string. */
function form_group(string $name, string $label, array $o, callable $control): void
{
    $err      = form_error($name);
    $required = $o['required'] ?? true;
    $describe = [];
    if (!empty($o['hint'])) {
        $describe[] = $name . '-hint';
    }
    if ($err !== '') {
        $describe[] = $name . '-error';
    }
    $attrs = ' id="' . e($name) . '" name="' . e($name) . '"'
        . ($err !== '' ? ' aria-invalid="true"' : '')
        . ($describe ? ' aria-describedby="' . e(implode(' ', $describe)) . '"' : '');
    foreach (($o['attrs'] ?? []) as $k => $v) {
        $attrs .= ' ' . e($k) . '="' . e($v) . '"';
    }
    $cls = 'input' . ($err !== '' ? ' input-error' : '');

    echo '<div class="', e($o['span'] ?? ''), '">';
    echo '<label for="', e($name), '" class="label">', e($label);
    if ($required) {
        echo ' <span class="req" aria-hidden="true">*</span>';
    }
    echo '</label>';
    $control($attrs, $cls);
    if (!empty($o['hint'])) {
        echo '<p id="', e($name), '-hint" class="hint">', e($o['hint']), '</p>';
    }
    if ($err !== '') {
        echo '<p id="', e($name), '-error" class="field-error">', e($err), '</p>';
    }
    echo '</div>';
}

/** @param array $o type, required, hint, span, attrs[] */
function form_input(string $name, string $label, array $o = []): void
{
    form_group($name, $label, $o, static function (string $attrs, string $cls) use ($name, $o): void {
        echo '<input type="', e($o['type'] ?? 'text'), '" class="', $cls, '" value="', e(form_value($name)), '"', $attrs, '>';
    });
}

/** @param array<string|int,string> $options value => label */
function form_select(string $name, string $label, array $options, array $o = []): void
{
    form_group($name, $label, $o, static function (string $attrs, string $cls) use ($name, $options, $o): void {
        $cur = form_value($name);
        echo '<select class="', $cls, '"', $attrs, '>';
        echo '<option value="">', e($o['placeholder'] ?? t('common.select')), '</option>';
        foreach ($options as $val => $text) {
            echo '<option value="', e($val), '"', ((string)$val === $cur ? ' selected' : ''), '>', e($text), '</option>';
        }
        echo '</select>';
    });
}

function form_textarea(string $name, string $label, array $o = []): void
{
    form_group($name, $label, $o, static function (string $attrs, string $cls) use ($name, $o): void {
        echo '<textarea rows="', (int)($o['rows'] ?? 2), '" class="', $cls, '"', $attrs, '>', e(form_value($name)), '</textarea>';
    });
}
