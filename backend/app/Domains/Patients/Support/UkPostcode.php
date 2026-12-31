<?php

namespace App\Domains\Patients\Support;

/** Postcodes are stored in capitals with one space. */
class UkPostcode
{
    public const PATTERN = '/\A[A-Z]{1,2}[0-9][A-Z0-9]? [0-9][A-Z]{2}\z/';

    public static function normalize(string $value): string
    {
        $compact = strtoupper(preg_replace('/\s+/u', '', $value) ?? '');

        return preg_replace('/\A(.+)(.{3})\z/', '$1 $2', $compact) ?? '';
    }
}
