<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Enums\StockState;

readonly class InventoryFilters
{
    public function __construct(
        public ?string $search,
        /** One of views(), or null for every medicine. */
        public ?string $view,
    ) {}

    /** @return list<string> */
    public static function views(): array
    {
        return ['attention', 'expired', 'expiring_soon', ...array_column(StockState::cases(), 'value')];
    }
}
