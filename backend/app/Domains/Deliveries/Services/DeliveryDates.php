<?php

namespace App\Domains\Deliveries\Services;

use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;

/** The only place that knows which dates a delivery can have. */
class DeliveryDates
{
    public static function first(): string
    {
        return UkDate::today();
    }

    public static function last(): string
    {
        return self::inDays(config('deliveries.dates.max_days_ahead'));
    }

    /** Only a proposal: staff can choose another date. */
    public static function proposedForNormal(): string
    {
        return self::inDays(config('deliveries.dates.normal_days'));
    }

    private static function inDays(int $days): string
    {
        return CarbonImmutable::parse(UkDate::today())->addDays($days)->toDateString();
    }
}
