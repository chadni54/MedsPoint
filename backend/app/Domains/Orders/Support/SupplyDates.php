<?php

namespace App\Domains\Orders\Support;

use Carbon\CarbonImmutable;

class SupplyDates
{
    /** The start date is day 1: 30 days from 23/12/2026 end on 21/01/2027. */
    public static function endsOn(string $startDate, int $daysOfSupply): string
    {
        return CarbonImmutable::parse($startDate)->addDays($daysOfSupply - 1)->toDateString();
    }
}
