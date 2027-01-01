<?php

namespace App\Domains\Orders\Enums;

enum OrderStatus: string
{
    case Received = 'received';
    /** Also after dispensing is finished, until the order is packed: see dispensed_at. */
    case Dispensing = 'dispensing';
    case Packed = 'packed';
    /** DeliveryProgressService sets the ones below. Nothing sets the first two until the rider app is built. */
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Failed = 'failed';

    /** A new delivery request can be created. After a failed delivery, staff reschedule the request it has. */
    public function isReadyForDelivery(): bool
    {
        return $this === self::Packed;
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
