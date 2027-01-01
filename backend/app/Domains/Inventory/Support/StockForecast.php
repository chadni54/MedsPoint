<?php

namespace App\Domains\Inventory\Support;

use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;

/**
 * An estimate from a simple average. The only place with these sums, so that the list, the
 * details and the alerts always agree. MedPoint has not approved the rules yet.
 */
readonly class StockForecast
{
    private function __construct(
        public int $historyDays,
        public ?float $averageDailyUse,
        public ?int $daysLeft,
        public ?string $runsOutOn,
        public ?int $projectedDemand,
        public ?int $suggestedQuantity,
        /** "not_enough_history", "no_usage" or null when there is a forecast. */
        public ?string $missingReason,
    ) {}

    /**
     * @param  int  $stock  What can be dispensed, so without expired batches.
     * @param  int  $used  Dispensed in the days of history.
     * @param  int  $historyDays  Full days until yesterday, at most "usage_days".
     * @param  int  $waiting  What orders that are not dispensed yet need.
     * @param  bool  $isOrdered  False for a medicine that the pharmacy does not use any more.
     */
    public static function of(int $stock, int $used, int $historyDays, int $waiting, ?int $minimum, bool $isOrdered = true): self
    {
        if ($historyDays < config('inventory.forecast.min_history_days')) {
            return new self($historyDays, null, null, null, null, null, 'not_enough_history');
        }

        if ($used === 0) {
            return new self($historyDays, 0.0, null, null, null, null, 'no_usage');
        }

        // Whole numbers until the end: a rounded average would move the date.
        $daysLeft = intdiv($stock * $historyDays, $used);
        $demand = max((int) ceil($used * config('inventory.forecast.cover_days') / $historyDays), $waiting);

        return new self(
            $historyDays,
            round($used / $historyDays, 1),
            $daysLeft,
            // A very slow medicine would give a date after the year 9999.
            $daysLeft > 3650 ? null : CarbonImmutable::parse(UkDate::today())->addDays($daysLeft)->toDateString(),
            $demand,
            $isOrdered ? max(0, $demand + ($minimum ?? 0) - $stock) : null,
            null,
        );
    }
}
