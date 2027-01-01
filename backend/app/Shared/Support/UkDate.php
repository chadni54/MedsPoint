<?php

namespace App\Shared\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Dates as staff in the UK see them. In summer, UTC is a day behind between 00:00 and 01:00. */
class UkDate
{
    private const TIME_ZONE = 'Europe/London';

    public static function today(): string
    {
        return self::of(now());
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIME_ZONE);
    }

    /** The moment when a clock in the UK shows this date and time, in summer and in winter. */
    public static function at(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("{$date} {$time}", self::TIME_ZONE);
    }

    /** The first moment of the day, that many days ago. For comparing with a saved time. */
    public static function startOfDaysAgo(int $days): CarbonImmutable
    {
        return self::now()->startOfDay()->subDays($days)->utc();
    }

    public static function of(CarbonInterface $time): string
    {
        return $time->copy()->setTimezone(self::TIME_ZONE)->toDateString();
    }
}
