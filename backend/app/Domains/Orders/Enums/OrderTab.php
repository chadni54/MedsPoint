<?php

namespace App\Domains\Orders\Enums;

/** The tabs of the list. Every status is in one of them, so the counts add up to All. */
enum OrderTab: string
{
    case ToDispense = 'to_dispense';
    case Dispensing = 'dispensing';
    case Packed = 'packed';
    case InDelivery = 'in_delivery';
    case Delivered = 'delivered';

    /** @return list<OrderStatus> */
    public function statuses(): array
    {
        return match ($this) {
            self::ToDispense => [OrderStatus::Received],
            self::Dispensing => [OrderStatus::Dispensing],
            self::Packed => [OrderStatus::Packed],
            // A failed delivery is still open: it is tried again, or the package comes back.
            self::InDelivery => [OrderStatus::OutForDelivery, OrderStatus::Failed],
            self::Delivered => [OrderStatus::Delivered],
        };
    }
}
