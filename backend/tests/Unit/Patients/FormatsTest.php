<?php

namespace Tests\Unit\Patients;

use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Patients\Support\UkMobile;
use App\Domains\Patients\Support\UkPostcode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormatsTest extends TestCase
{
    public function test_nhs_numbers_pass_the_modulus_11_check(): void
    {
        foreach (['9990000018', '9990000026', '9990000034', '9990000107', '9990000123'] as $number) {
            $this->assertTrue(NhsNumber::isValid($number), $number);
        }

        foreach (['9990000019', '0000000001', '999000001', '99900000180', '999000001a', "9990000018\n", '٩٩٩٠٠٠٠٠١٨', ''] as $number) {
            $this->assertFalse(NhsNumber::isValid($number), $number);
        }
    }

    public function test_only_the_last_four_digits_are_left_by_the_mask(): void
    {
        $this->assertSame('******0018', NhsNumber::mask('9990000018'));
    }

    #[DataProvider('mobiles')]
    public function test_mobile_numbers_are_stored_in_one_format(string $typed, bool $isValid): void
    {
        $normalized = UkMobile::normalize($typed);

        $this->assertSame($isValid, preg_match(UkMobile::PATTERN, $normalized) === 1);

        if ($isValid) {
            $this->assertSame('+447700900123', $normalized);
        }
    }

    /** @return array<string, array{string, bool}> */
    public static function mobiles(): array
    {
        return [
            'national' => ['07700 900123', true],
            'international' => ['+44 7700 900123', true],
            'with (0)' => ['+44 (0)7700 900123', true],
            'with 00' => ['0044 7700-900123', true],
            'without a plus' => ['447700900123', true],
            'landline' => ['0161 496 0000', false],
            'personal number' => ['07012 345678', false],
            'too short' => ['07700 90012', false],
            'too long' => ['07700 9001234', false],
            'another country' => ['+33 7700 900123', false],
            'empty' => ['', false],
        ];
    }

    public function test_postcodes_are_stored_in_capitals_with_one_space(): void
    {
        foreach (['m11ae' => 'M1 1AE', ' sw1a  1aa ' => 'SW1A 1AA', 'EC1A1BB' => 'EC1A 1BB', 'b33 8th' => 'B33 8TH'] as $typed => $stored) {
            $this->assertSame($stored, UkPostcode::normalize($typed));
            $this->assertMatchesRegularExpression(UkPostcode::PATTERN, $stored);
        }

        foreach (['', 'M1', '12345', 'M1 1A', 'MANCHESTER'] as $typed) {
            $this->assertDoesNotMatchRegularExpression(UkPostcode::PATTERN, UkPostcode::normalize($typed));
        }
    }
}
