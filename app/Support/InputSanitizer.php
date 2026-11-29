<?php

namespace App\Support;

final class InputSanitizer
{
    public static function text(mixed $value): mixed
    {
        return is_string($value) ? trim(strip_tags($value)) : $value;
    }

    public static function email(mixed $value): mixed
    {
        return is_string($value) ? strtolower(trim(strip_tags($value))) : $value;
    }

    public static function currency(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        if (! preg_match('/\A(?:\p{Sc}\h*)?(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d{1,2})?\z/u', $value)) {
            return $value;
        }

        return preg_replace('/[,\p{Sc}\h]/u', '', $value);
    }

    public static function percentage(mixed $value): mixed
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return $value;
        }

        $raw = trim((string) $value);

        if (! preg_match('/\A\d+(?:\.\d{1,4})?\z/', $raw)) {
            return $value;
        }

        $rate = (float) $raw;

        return $rate > 1 ? round($rate / 100, 4) : $rate;
    }
}
