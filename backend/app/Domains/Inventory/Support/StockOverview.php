<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Enums\StockStatus;
use App\Domains\Medicines\Models\Medicine;

/** One medicine with everything that is worked out from its stock. */
readonly class StockOverview
{
    public function __construct(
        public Medicine $medicine,
        /** For the days of the low stock alert. Null without a pack size. */
        public ?StockDemand $demand,
        /** For the days that the person chose, or null. */
        public ?StockDemand $forecast,
        /** @var array{on: string, by: ?string}|null */
        public ?array $lastChange,
        /** Another medicine of the list has the same name and strength. */
        public bool $isShared = false,
    ) {}

    public function status(): StockStatus
    {
        return match (true) {
            $this->demand === null => StockStatus::NoPackSize,
            $this->demand->isLow() => StockStatus::Low,
            $this->medicine->usableStock() === 0 => StockStatus::NoStock,
            default => StockStatus::InStock,
        };
    }

    public function isLow(): bool
    {
        return $this->status() === StockStatus::Low;
    }
}
