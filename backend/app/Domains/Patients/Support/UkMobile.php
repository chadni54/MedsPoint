<?php

namespace App\Domains\Patients\Support;

/** Mobile numbers are stored as +447700900123. */
class UkMobile
{
    /** 070 numbers are personal numbers, not mobiles. */
    public const PATTERN = '/\A\+447[1-9][0-9]{8}\z/';

    /** Turns 07700 900123, 0044 7700 900123 and +44 (0)7700 900123 into the stored format. */
    public static function normalize(string $value): string
    {
        $compact = preg_replace('/[\s().\-]+/u', '', $value) ?? '';

        return preg_replace('/\A(?:(?:\+|00)?440?|0)(?=7)/', '+44', $compact) ?? '';
    }

    /** +447700900123 as 07700 900123. */
    public static function display(string $mobile): string
    {
        return preg_replace('/\A\+44(\d{4})(\d{6})\z/', '0$1 $2', $mobile) ?? $mobile;
    }

    /**
     * LIKE patterns that find a typed part of a number, whether it is written as 07700,
     * +44 7700 or 900123.
     *
     * @param  string  $digits  Digits only.
     * @return list<string>
     */
    public static function searchPatterns(string $digits): array
    {
        $patterns = ["%{$digits}%"];

        if (preg_match('/\A(?:(?:00)?440?|0)(\d*)\z/', $digits, $match) === 1) {
            $patterns[] = "+44{$match[1]}%";
        }

        return $patterns;
    }
}
