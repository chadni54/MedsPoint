<?php

namespace App\Domains\Orders\Enums;

enum OrderStatus: string
{
    case Received = 'received';
    /** Also after dispensing is finished, until the order is packed: see dispensed_at. */
    case Dispensing = 'dispensing';
    case Packed = 'packed';
    /** The Deliveries module sets the last three when it is built. */
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Failed = 'failed';

    /** A new delivery request can be created. After a failed delivery, the package is still packed. */
    public function isReadyForDelivery(): bool
    {
        return in_array($this, [self::Packed, self::Failed], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Order received',
            self::Dispensing => 'Dispensing',
            self::Packed => 'Packed',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Failed => 'Failed',
        };
    }
}
