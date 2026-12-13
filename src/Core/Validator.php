<?php
declare(strict_types=1);

namespace RealEstate\Core;

/**
 * Small rule-based validator. Rules are pipe-separated strings:
 * required, email, max:N, min:N, int, numeric, date, future, in:a,b, phone.
 */
final class Validator
{
    private array $errors = [];
    private array $clean = [];

    public function __construct(private readonly array $input)
    {
    }

    public static function make(array $input, array $rules, array $labels = []): self
    {
        $v = new self($input);
        foreach ($rules as $field => $ruleString) {
            $v->check($field, explode('|', $ruleString), $labels[$field] ?? ucfirst(str_replace('_', ' ', $field)));
        }
        return $v;
    }

    private function check(string $field, array $rules, string $label): void
    {
        $raw = $this->input[$field] ?? '';
        $value = is_string($raw) ? trim($raw) : '';

        if ($value === '') {
            if (in_array('required', $rules, true)) {
                $this->errors[$field] = "{$label} is required.";
            }
            $this->clean[$field] = null;
            return;
        }

        foreach ($rules as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $error = match ($name) {
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
                'max' => mb_strlen($value) <= (int) $arg ? null : "{$label} must be at most {$arg} characters.",
                'min' => mb_strlen($value) >= (int) $arg ? null : "{$label} must be at least {$arg} characters.",
                'int' => preg_match('/^-?\d+$/', $value) ? null : "{$label} must be a whole number.",
                'numeric' => is_numeric($value) && (float) $value >= 0 ? null : "{$label} must be a positive number.",
                'between' => $this->between($value, (string) $arg) ? null : "{$label} is out of range.",
                'date' => $this->isDate($value) ? null : "{$label} must be a valid date.",
                'future' => $this->isDate($value) && $value >= date('Y-m-d') ? null : "{$label} can't be in the past.",
                'in' => in_array($value, explode(',', (string) $arg), true) ? null : "Choose a valid {$label}.",
                'phone' => preg_match('/^\+?[0-9 ()\-]{6,20}$/', $value) ? null : 'Enter a valid phone number.',
                default => null,
            };
            if ($error !== null) {
                $this->errors[$field] = $error;
                break;
            }
        }
        $this->clean[$field] = $value;
    }

    private function between(string $value, string $range): bool
    {
        [$min, $max] = explode(',', $range);
        return is_numeric($value) && (float) $value >= (float) $min && (float) $value <= (float) $max;
    }

    private function isDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function validated(): array
    {
        return $this->clean;
    }
}
