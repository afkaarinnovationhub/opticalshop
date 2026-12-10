<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal validator.
 *
 *   $v = Validator::make($_POST, [
 *       'name'  => 'required|max:100',
 *       'price' => 'required|numeric|min:0',
 *       'role'  => 'required|in:admin,doctor,cashier',
 *   ]);
 *   if ($v->fails()) { ... $v->errors() ... }
 *
 * Rules: required, max:N (chars), min:N (number), maxval:N, numeric, integer,
 *        in:a,b,c, phone, alpha_dash, confirmed (expects field_confirmation).
 */
final class Validator
{
    private array $errors = [];

    private function __construct(private array $data, private array $labels = [])
    {
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $v = new self($data, $labels);
        foreach ($rules as $field => $ruleString) {
            $v->check($field, explode('|', $ruleString));
        }
        return $v;
    }

    private function label(string $field): string
    {
        return $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }

    private function check(string $field, array $rules): void
    {
        $value = $this->data[$field] ?? null;
        $value = is_string($value) ? trim($value) : $value;
        $empty = $value === null || $value === '' || $value === [];
        $label = $this->label($field);

        foreach ($rules as $rule) {
            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

            if ($name === 'required') {
                if ($empty) {
                    $this->errors[$field] = "$label is required.";
                    return;
                }
                continue;
            }
            if ($empty) {
                continue; // optional fields: skip remaining rules when blank
            }

            $msg = match ($name) {
                'max'        => mb_strlen((string) $value) > (int) $param ? "$label must be at most $param characters." : null,
                'minlen'     => mb_strlen((string) $value) < (int) $param ? "$label must be at least $param characters." : null,
                'numeric'    => !is_numeric($value) ? "$label must be a number." : null,
                'integer'    => filter_var($value, FILTER_VALIDATE_INT) === false ? "$label must be a whole number." : null,
                'min'        => (!is_numeric($value) || (float) $value < (float) $param) ? "$label must be at least $param." : null,
                'maxval'     => (!is_numeric($value) || (float) $value > (float) $param) ? "$label must be at most $param." : null,
                'in'         => !in_array((string) $value, explode(',', (string) $param), true) ? "$label is invalid." : null,
                'phone'      => !preg_match('/^\+?[0-9 \-]{6,20}$/', (string) $value) ? "$label must be a valid phone number." : null,
                'alpha_dash' => !preg_match('/^[A-Za-z0-9_\-\.]+$/', (string) $value) ? "$label may only contain letters, numbers, dots, dashes and underscores." : null,
                'confirmed'  => ($value !== ($this->data[$field . '_confirmation'] ?? null)) ? "$label confirmation does not match." : null,
                default      => throw new \InvalidArgumentException("Unknown rule $name"),
            };
            if ($msg !== null) {
                $this->errors[$field] = $msg;
                return;
            }
        }
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function fails(): bool
    {
        return (bool) $this->errors;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
