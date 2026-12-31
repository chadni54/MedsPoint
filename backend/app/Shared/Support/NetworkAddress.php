<?php

namespace App\Shared\Support;

class NetworkAddress
{
    /**
     * The value to count requests by. One IPv6 connection usually owns a whole /64, so a
     * client could use a new full address each time. IPv4 addresses are used as they are.
     */
    public static function limitKey(string $ip): string
    {
        $bytes = @inet_pton($ip);

        if ($bytes === false || strlen($bytes) === 4) {
            return $ip;
        }

        $isMappedIpv4 = str_starts_with($bytes, str_repeat("\0", 10)."\xff\xff");

        return $isMappedIpv4
            ? inet_ntop(substr($bytes, 12))
            : inet_ntop(substr($bytes, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
