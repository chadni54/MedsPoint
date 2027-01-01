<?php

namespace App\Domains\Inventory\Enums;

enum MovementReason: string
{
    case Expired = 'expired';
    case Damaged = 'damaged';
    case ReturnedToSupplier = 'returned_to_supplier';
    case Count = 'count';
    case EntryMistake = 'entry_mistake';
    /** Needs a note. */
    case Other = 'other';

    /** @return list<self> */
    public static function forStockOut(): array
    {
        return [self::Expired, self::Damaged, self::ReturnedToSupplier, self::Other];
    }

    /** @return list<self> */
    public static function forAdjustment(): array
    {
        return [self::Count, self::EntryMistake, self::Other];
    }
}
