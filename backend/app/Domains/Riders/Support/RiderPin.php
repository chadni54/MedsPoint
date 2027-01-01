<?php

namespace App\Domains\Riders\Support;

/** PINs are text: 048213 loses its zero as a number. */
class RiderPin
{
    public const LENGTH = 6;

    public static function temporary(): string
    {
        do {
            $pin = '';

            for ($i = 0; $i < self::LENGTH; $i++) {
                $pin .= random_int(0, 9);
            }
        } while (self::isSimple($pin));

        return $pin;
    }

    /** AUTH-20: 111111, 121212, 123123, 123456 or 987654. */
    public static function isSimple(#[\SensitiveParameter] string $pin): bool
    {
        $isRepeated = preg_match('/\A(\d{1,3})\1+\z/', $pin) === 1;

        return $isRepeated || str_contains('01234567890', $pin) || str_contains('09876543210', $pin);
    }
}
