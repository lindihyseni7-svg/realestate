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
                $this->errors[$field] = "Fusha \"{$label}\" është e detyrueshme.";
            }
            $this->clean[$field] = null;
            return;
        }

        foreach ($rules as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $error = match ($name) {
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Shkruani një adresë email të vlefshme.',
                'max' => mb_strlen($value) <= (int) $arg ? null : "Fusha \"{$label}\" mund të ketë deri në {$arg} karaktere.",
                'min' => mb_strlen($value) >= (int) $arg ? null : "Fusha \"{$label}\" duhet të ketë të paktën {$arg} karaktere.",
                'int' => preg_match('/^-?\d+$/', $value) ? null : "Fusha \"{$label}\" duhet të jetë numër i plotë.",
                'numeric' => is_numeric($value) && (float) $value >= 0 ? null : "Fusha \"{$label}\" duhet të jetë numër pozitiv.",
                'between' => $this->between($value, (string) $arg) ? null : "Vlera e fushës \"{$label}\" nuk është e pranueshme.",
                'date' => $this->isDate($value) ? null : "Fusha \"{$label}\" duhet të jetë datë e vlefshme.",
                'future' => $this->isDate($value) && $value >= date('Y-m-d') ? null : "Data nuk mund të jetë në të kaluarën.",
                'in' => in_array($value, explode(',', (string) $arg), true) ? null : "Zgjidhni një vlerë të vlefshme për \"{$label}\".",
                'phone' => preg_match('/^\+?[0-9 ()\-]{6,20}$/', $value) ? null : 'Shkruani një numër telefoni të vlefshëm.',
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
