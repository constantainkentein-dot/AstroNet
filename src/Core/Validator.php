<?php

declare(strict_types=1);

namespace Astronet\Core;

final class Validator
{
    private array $errors = [];

    public function validate(array $data, array $rules): array
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $ruleList = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $exists = array_key_exists($field, $data);
            $value = $exists ? $data[$field] : null;
            $isNullable = in_array('nullable', $ruleList, true);
            $isRequired = in_array('required', $ruleList, true);

            if (($value === null || (is_string($value) && trim($value) === '') || $value === []) && !$isRequired) {
                if ($isNullable || !$exists) {
                    continue;
                }
            }

            foreach ($ruleList as $rule) {
                $param = null;
                if (str_contains($rule, ':')) {
                    [$rule, $param] = explode(':', $rule, 2);
                }

                $this->applyRule($field, $value, $rule, $param, $data);
            }
        }

        return $this->errors;
    }

    private function applyRule(string $field, mixed $value, string $rule, ?string $param, array $data): void
    {
        switch ($rule) {
            case 'required':
                $emptyString = is_string($value) && trim($value) === '';
                $emptyArray = is_array($value) && count($value) === 0;
                if ($value === null || $emptyString || $emptyArray) {
                    $this->addError($field, "{$field} wajib diisi.");
                }
                break;

            case 'string':
                if (!is_string($value)) {
                    $this->addError($field, "{$field} harus berupa teks.");
                }
                break;

            case 'email':
                if (!is_string($value) || filter_var(trim($value), FILTER_VALIDATE_EMAIL) === false) {
                    $this->addError($field, 'Format email tidak valid.');
                }
                break;

            case 'username':
                if (!is_string($value) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{2,29}$/', trim($value))) {
                    $this->addError($field, 'Username harus 3-30 karakter (huruf, angka, titik, underscore, atau strip) dan diawali huruf/angka.');
                }
                break;

            case 'strong_password':
                if (!is_string($value) || strlen($value) < 8 || strlen($value) > 128) {
                    $this->addError($field, 'Password harus terdiri dari 8 hingga 128 karakter.');
                } elseif (!preg_match('/[A-Za-z]/', $value) || !preg_match('/\d/', $value)) {
                    $this->addError($field, 'Password harus mengandung minimal 1 huruf dan 1 angka.');
                }
                break;

            case 'otp':
                if (!is_string($value) || !preg_match('/^\d{6}$/', trim($value))) {
                    $this->addError($field, 'Kode verifikasi harus berupa 6 digit angka.');
                }
                break;

            case 'min':
                $min = (int) $param;
                if (is_string($value) && mb_strlen(trim($value)) < $min) {
                    $this->addError($field, "{$field} minimal {$min} karakter.");
                }
                break;

            case 'max':
                $max = (int) $param;
                if (is_string($value) && mb_strlen(trim($value)) > $max) {
                    $this->addError($field, "{$field} maksimal {$max} karakter.");
                }
                break;

            case 'same':
                $other = $data[$param] ?? null;
                if ($value !== $other) {
                    $this->addError($field, "Konfirmasi {$param} tidak cocok.");
                }
                break;

            case 'in':
                $allowed = explode(',', (string) $param);
                if (!in_array((string) $value, $allowed, true)) {
                    $this->addError($field, "{$field} harus salah satu dari: " . implode(', ', $allowed) . '.');
                }
                break;

            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "{$field} harus berupa bilangan bulat.");
                }
                break;

            case 'boolean':
                if (!is_bool($value) && !in_array($value, [0, 1, '0', '1', 'true', 'false'], true)) {
                    $this->addError($field, "{$field} harus berupa boolean.");
                }
                break;

            case 'array':
                if (!is_array($value)) {
                    $this->addError($field, "{$field} harus berupa array.");
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
}
