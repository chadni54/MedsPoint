<?php

namespace App\Domains\Patients\Support;

use Illuminate\Http\Request;

class NhsNumber
{
    public const PERMISSION = 'patients.view_nhs_number';

    private const REQUEST_KEY = 'sees_full_nhs_number';

    public static function normalize(#[\SensitiveParameter] string $value): string
    {
        return preg_replace('/\s+/u', '', $value) ?? '';
    }

    /** Ten digits whose last one passes the Modulus 11 check. */
    public static function isValid(#[\SensitiveParameter] string $number): bool
    {
        if (preg_match('/\A[0-9]{10}\z/', $number) !== 1) {
            return false;
        }

        $sum = 0;

        for ($position = 0; $position < 9; $position++) {
            $sum += (int) $number[$position] * (10 - $position);
        }

        // 10 can never equal one digit, so those numbers are refused as well.
        return (11 - $sum % 11) % 11 === (int) $number[9];
    }

    public static function mask(#[\SensitiveParameter] string $number): string
    {
        return '******'.substr($number, -4);
    }

    /** The number as this person may see it: in full, or only the last 4 digits. */
    public static function for(Request $request, #[\SensitiveParameter] string $number): string
    {
        return self::isVisibleTo($request) ? $number : self::mask($number);
    }

    /** Asked once for each request, not once for each row of a list. */
    public static function isVisibleTo(Request $request): bool
    {
        if (! $request->attributes->has(self::REQUEST_KEY)) {
            $request->attributes->set(self::REQUEST_KEY, $request->user()?->can(self::PERMISSION) ?? false);
        }

        return $request->attributes->get(self::REQUEST_KEY);
    }
}
