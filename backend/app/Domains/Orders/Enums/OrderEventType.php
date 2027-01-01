<?php

namespace App\Domains\Orders\Enums;

enum OrderEventType: string
{
    case Received = 'received';
    case Edited = 'edited';
    case DispensingStarted = 'dispensing_started';
    case DispensingFinished = 'dispensing_finished';
    case Packed = 'packed';
    /** The package got another label. */
    case BarcodeChanged = 'barcode_changed';
    case DeliveryFailed = 'delivery_failed';
    case DeliveryRescheduled = 'delivery_rescheduled';
}
