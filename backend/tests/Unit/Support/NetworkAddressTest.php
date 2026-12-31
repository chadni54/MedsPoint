<?php

namespace Tests\Unit\Support;

use App\Shared\Support\NetworkAddress;
use PHPUnit\Framework\TestCase;

class NetworkAddressTest extends TestCase
{
    public function test_ipv6_is_counted_by_its_64_bit_network(): void
    {
        $this->assertSame('2001:db8:1:2::/64', NetworkAddress::limitKey('2001:db8:1:2:aaaa::1'));
        $this->assertSame('2001:db8:1:2::/64', NetworkAddress::limitKey('2001:db8:1:2:bbbb::9'));
        $this->assertSame('2001:db8:1:3::/64', NetworkAddress::limitKey('2001:db8:1:3::1'));
    }

    public function test_ipv4_is_counted_as_it_is(): void
    {
        $this->assertSame('203.0.113.7', NetworkAddress::limitKey('203.0.113.7'));
        $this->assertSame('203.0.113.7', NetworkAddress::limitKey('::ffff:203.0.113.7'));
    }
}
