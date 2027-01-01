<?php

namespace App\Domains\Schedule\Support;

use Carbon\CarbonImmutable;

/** The only place that knows which times staff can choose. */
class TimeSlots
{
    /** @return list<string> Such as 08:00, 08:30 and so on. */
    public static function times(): array
    {
        $time = CarbonImmutable::parse(config('schedule.slots.first'));
        $last = CarbonImmutable::parse(config('schedule.slots.last'));
        $times = [];

        while ($time <= $last) {
            $times[] = $time->format('H:i');
            $time = $time->addMinutes(config('schedule.slots.minutes'));
        }

        return $times;
    }
}
