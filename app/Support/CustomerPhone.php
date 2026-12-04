<?php

declare(strict_types=1);

namespace App\Support;

final class CustomerPhone
{
    public static function normalize(string $value): string
    {
        $digits = (string) preg_replace('/[^0-9]/', '', $value);

        return strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : $digits;
    }

    public static function loginNumber(string $value): ?string
    {
        if (preg_match('/^[+0-9\s()\-]+$/D', $value) !== 1) {
            return null;
        }

        $normalized = self::normalize($value);

        return $normalized !== '' ? $normalized : null;
    }
}
