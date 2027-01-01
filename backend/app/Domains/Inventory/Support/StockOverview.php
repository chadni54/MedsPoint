<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Enums\StockState;
use App\Domains\Medicines\Models\Medicine;

/** One medicine with everything that is worked out from its stock. */
readonly class StockOverview
{
    public function __construct(
        public Medicine $medicine,
        public int $waiting,
        public StockForecast $forecast,
        public StockState $state,
    ) {}

    /** An inactive medicine is not ordered again, so nobody has to act. */
    public function isAlert(): bool
    {
        return $this->medicine->is_active && $this->state->isAlert();
    }

    public function needsAttention(): bool
    {
        return $this->isAlert() || $this->medicine->expiredStock() > 0;
    }
}
