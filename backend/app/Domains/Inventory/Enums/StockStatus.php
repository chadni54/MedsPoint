<?php

namespace App\Domains\Inventory\Enums;

/** Worked out when it is read, never saved. The cases are in the order of the list. */
enum StockStatus: string
{
    case Low = 'low';
    /** Without a pack size there are no boxes to compare. */
    case NoPackSize = 'no_pack_size';
    case InStock = 'in_stock';
    /** Nothing to dispense, but nobody is due either. */
    case NoStock = 'no_stock';

    /** 0 comes first in the list. */
    public function rank(): int
    {
        return array_search($this, self::cases(), true);
    }
}
