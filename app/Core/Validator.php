<?php

namespace App\Core;

class Validator
{
    public static function required(string $value): bool
    {
        return trim($value) !== '';
    }

    public static function email(string $value): bool
    {
        return (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
    }

    public static function minLength(string $value, int $length): bool
    {
        return mb_strlen(trim($value)) >= $length;
    }

    public static function integer(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    public static function phone(string $value): bool
    {
        $value = trim($value);

        if ($value === '') {
            return true;
        }

        return (bool) preg_match('/^[0-9]{10,15}$/', $value);
    }

    public static function strongPassword(string $value): bool
    {
        $value = trim($value);

        return strlen($value) >= 8
            && preg_match('/[A-Z]/', $value)
            && preg_match('/[a-z]/', $value)
            && preg_match('/[0-9]/', $value)
            && preg_match('/[^A-Za-z0-9]/', $value);
    }
}