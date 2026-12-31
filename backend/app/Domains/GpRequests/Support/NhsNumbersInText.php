<?php

namespace App\Domains\GpRequests\Support;

use App\Domains\Patients\Support\NhsNumber;

class NhsNumbersInText
{
    // Not part of a longer number, so UK phone numbers do not match. \h includes the
    // non-breaking space of pasted text.
    private const PATTERN = '/(?<!\d)\d{3}[\h.\-–]{0,2}\d{3}[\h.\-–]{0,2}\d{4}(?!\d)/u';

    /** Hides everything that has the form of an NHS number, also an older or mistyped one. */
    public static function mask(#[\SensitiveParameter] string $text): string
    {
        return preg_replace_callback(self::PATTERN, fn (array $match) => NhsNumber::mask($match[0]), $text) ?? '';
    }

    public static function contains(#[\SensitiveParameter] string $text): bool
    {
        preg_match_all(self::PATTERN, $text, $matches);

        foreach ($matches[0] as $match) {
            if (NhsNumber::isValid(preg_replace('/\D/', '', $match))) {
                return true;
            }
        }

        return false;
    }
}
