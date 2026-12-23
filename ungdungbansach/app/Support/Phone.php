<?php

namespace App\Support;

final class Phone
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $value = preg_replace('/[\s().-]+/', '', trim($value));
        if (str_starts_with($value, '+84')) {
            $value = '0'.substr($value, 3);
        } elseif (str_starts_with($value, '84') && strlen($value) === 11) {
            $value = '0'.substr($value, 2);
        }

        return $value;
    }
}
