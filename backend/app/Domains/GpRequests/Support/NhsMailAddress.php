<?php

namespace App\Domains\GpRequests\Support;

/** Patient details go only to nhs.net addresses. */
class NhsMailAddress
{
    private const DOMAIN = 'nhs.net';

    public const MESSAGE = 'Enter an nhs.net address. Patient details can only be sent there.';

    /** Compares the whole domain: "gp@fakenhs.net" also ends in "nhs.net". */
    public static function isValid(?string $address): bool
    {
        return $address !== null
            && filter_var($address, FILTER_VALIDATE_EMAIL) !== false
            && strtolower(substr($address, strrpos($address, '@') + 1)) === self::DOMAIN;
    }
}
