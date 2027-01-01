<?php

namespace App\Domains\Inventory\Enums;

/** Worked out when it is read, never saved. The cases are in the order in which they matter. */
enum StockState: string
{
    case OutOfStock = 'out_of_stock';
    case BelowMinimum = 'below_minimum';
    case Reorder = 'reorder';
    case RunsOutSoon = 'runs_out_soon';
    case LevelsNotSet = 'levels_not_set';
    case InStock = 'in_stock';

    public static function of(int $stock, ?int $minimum, ?int $reorderLevel, ?int $daysLeft): self
    {
        return match (true) {
            $stock === 0 => self::OutOfStock,
            $minimum !== null && $stock < $minimum => self::BelowMinimum,
            $reorderLevel !== null && $stock <= $reorderLevel => self::Reorder,
            $daysLeft !== null && $daysLeft <= config('inventory.forecast.lead_days') => self::RunsOutSoon,
            $reorderLevel === null => self::LevelsNotSet,
            default => self::InStock,
        };
    }

    public function isAlert(): bool
    {
        return $this !== self::LevelsNotSet && $this !== self::InStock;
    }

    /** 0 comes first in the list. */
    public function rank(): int
    {
        return array_search($this, self::cases(), true);
    }
}
