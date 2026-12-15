<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validator ringan.
 * Aturan: required, max:N, min:N, email, int, in:a,b,c, date
 * Contoh: ['title' => 'required|max:200', 'year' => 'int']
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data, private array $rules, private array $labels = []) {}

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $v = new self($data, $rules, $labels);
        $v->run();
        return $v;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $value = trim((string) ($this->data[$field] ?? ''));
            $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $rules = explode('|', $ruleString);
            $required = in_array('required', $rules, true);

            if ($value === '') {
                if ($required) {
                    $this->errors[$field] = "$label wajib diisi.";
                }
                continue;
            }

            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $msg = match ($name) {
                    'max'   => text_length($value) > (int) $arg ? "$label maksimal $arg karakter." : null,
                    'min'   => text_length($value) < (int) $arg ? "$label minimal $arg karakter." : null,
                    'email' => !filter_var($value, FILTER_VALIDATE_EMAIL) ? "$label tidak valid." : null,
                    'int'   => filter_var($value, FILTER_VALIDATE_INT) === false ? "$label harus berupa angka bulat." : null,
                    'in'    => !in_array($value, explode(',', (string) $arg), true) ? "$label tidak valid." : null,
                    'date'  => !strtotime($value) ? "$label bukan tanggal yang valid." : null,
                    default => null,
                };
                if ($msg) {
                    $this->errors[$field] = $msg;
                    break;
                }
            }
        }
    }
}
