<?php

namespace App\Helpers;

class ValidationHelper
{
    private array $data;
    private array $errors = [];
    private array $rules;

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
    }

    public function validate(): bool
    {
        $this->errors = [];
        foreach ($this->rules as $field => $ruleSet) {
            $ruleList = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $value = $this->data[$field] ?? null;
            foreach ($ruleList as $rule) {
                $parts = explode(':', $rule, 2);
                $ruleName = $parts[0];
                $param = $parts[1] ?? null;
                $error = $this->applyRule($field, $value, $ruleName, $param);
                if ($error) {
                    $this->errors[$field][] = $error;
                    break;
                }
            }
        }
        return empty($this->errors);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    private function applyRule(string $field, mixed $value, string $rule, ?string $param): ?string
    {
        return match ($rule) {
            'required' => ($value === null || $value === '') ? "{$field} is required" : null,
            'string'   => (!is_string($value)) ? "{$field} must be a string" : null,
            'numeric'  => (!is_numeric($value)) ? "{$field} must be numeric" : null,
            'integer'  => (!is_int($value) && !ctype_digit((string)$value)) ? "{$field} must be an integer" : null,
            'email'    => (!filter_var($value, FILTER_VALIDATE_EMAIL)) ? "{$field} must be a valid email" : null,
            'min'      => (is_string($value) && strlen($value) < (int)$param) ? "{$field} must be at least {$param} characters" : null,
            'max'      => (is_string($value) && strlen($value) > (int)$param) ? "{$field} must not exceed {$param} characters" : null,
            'in'       => $param ? (in_array($value, explode(',', $param)) ? null : "{$field} must be one of: {$param}") : null,
            'date'     => (!strtotime((string)$value)) ? "{$field} must be a valid date" : null,
            'boolean'  => (!in_array($value, [true, false, 'true', 'false', 0, 1, '0', '1'], true)) ? "{$field} must be a boolean" : null,
            default    => null,
        };
    }
}
