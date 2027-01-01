<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Enums\StockStatus;

readonly class InventoryFilters
{
    public const EXPIRED = 'expired';

    public const EXPIRING_SOON = 'expiring_soon';

    public function __construct(
        public ?string $search = null,
        /** One of statuses(), or null for every medicine. */
        public ?string $status = null,
    ) {}

    /** @return list<string> */
    public static function statuses(): array
    {
        return [...array_column(StockStatus::cases(), 'value'), self::EXPIRED, self::EXPIRING_SOON];
    }

    public function fits(StockOverview $row): bool
    {
        return match ($this->status) {
            null => true,
            self::EXPIRED => $row->medicine->expiredStock() > 0,
            self::EXPIRING_SOON => $row->medicine->expiringStock() > 0,
            default => $row->status()->value === $this->status,
        };
    }
}
