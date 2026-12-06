<?php
declare(strict_types=1);

/**
 * Small server-side validator.
 *
 *   $v = new Validator($_POST, [
 *       'name_bn' => 'required|bn_text|max:120',
 *       'gender'  => 'required|in:male,female,other',
 *   ], ['name_bn' => t('field.name_bn')]);
 *   if (!$v->passes()) { $errors = $v->errors(); }
 *
 * Rules: required, max:n, min:n, in:a,b,c, numeric, digits:n, date, past_date, mobile_bd, bn_text, en_text,
 *        email, gpa, same:field, year
 * Every rule except `required` is skipped when the field is empty.
 * Messages come from lang keys validation.<rule> with :label, :max, :min, :digits placeholders.
 */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];
    /** @var array<string,string> cleaned values (trimmed, Bangla digits converted for numeric-type rules) */
    private array $clean = [];

    public function __construct(private array $data, private array $rules, private array $labels = [])
    {
        $this->run();
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string,string> field => first error message */
    public function errors(): array
    {
        return $this->errors;
    }

    public function error(string $field): string
    {
        return $this->errors[$field] ?? '';
    }

    /** Trimmed value of a field (digit-normalised for numeric-type fields). */
    public function value(string $field): string
    {
        return $this->clean[$field] ?? '';
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $raw = $this->data[$field] ?? '';
            $value = is_string($raw) ? trim($raw) : '';
            $rules = explode('|', $ruleString);

            $numeric = array_intersect(
                array_map(static fn($r) => explode(':', $r, 2)[0], $rules),
                ['numeric', 'digits', 'date', 'past_date', 'mobile_bd', 'gpa', 'year']
            );
            if ($numeric) {
                $value = en_digits($value);
            }
            $this->clean[$field] = $value;

            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, '');
                if ($name !== 'required' && $value === '') {
                    continue;
                }
                if (!$this->check($name, $arg, $value)) {
                    $label = $this->labels[$field] ?? $field;
                    $this->errors[$field] = t('validation.' . $name, [
                        'label' => $label, 'max' => $arg, 'min' => $arg, 'digits' => $arg, 'other' => $this->labels[$arg] ?? $arg,
                    ]);
                    break;
                }
            }
        }
    }

    private function check(string $rule, string $arg, string $v): bool
    {
        return match ($rule) {
            'required'  => $v !== '',
            'max'       => mb_strlen($v) <= (int)$arg,
            'min'       => mb_strlen($v) >= (int)$arg,
            'in'        => in_array($v, explode(',', $arg), true),
            'numeric'   => ctype_digit($v),
            'digits'    => ctype_digit($v) && strlen($v) === (int)$arg,
            'date'      => $this->validDate($v),
            'past_date' => $this->validDate($v) && $v < date('Y-m-d'),
            'mobile_bd' => (bool)preg_match('/^01[3-9]\d{8}$/', $v),
            'bn_text'   => (bool)preg_match('/^[\x{0980}-\x{09FF}\x{200C}\x{200D}\s.\-]+$/u', $v),
            'en_text'   => (bool)preg_match("/^[A-Za-z\s.\-']+$/", $v),
            'email'     => filter_var($v, FILTER_VALIDATE_EMAIL) !== false,
            'gpa'       => (bool)preg_match('/^[0-5](\.\d{1,2})?$/', $v) && (float)$v <= 5.0,
            'same'      => $v === (string)($this->data[$arg] ?? ''),
            'year'      => (bool)preg_match('/^(19|20)\d{2}$/', $v),
            default     => throw new InvalidArgumentException("Unknown validation rule: $rule"),
        };
    }

    private function validDate(string $v): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d !== false && $d->format('Y-m-d') === $v;
    }
}
