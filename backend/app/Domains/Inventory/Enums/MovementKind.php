<?php

namespace App\Domains\Inventory\Enums;

enum MovementKind: string
{
    /** The stock on the day that the history began. */
    case Opening = 'opening';
    case StockIn = 'stock_in';
    /** The only kind that counts as consumption. */
    case Dispensed = 'dispensed';
    case StockOut = 'stock_out';
    case Adjustment = 'adjustment';
    /** Another batch number or expiry date. It changes no quantity. */
    case BatchCorrected = 'batch_corrected';
}
