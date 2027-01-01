<?php

namespace App\Domains\Deliveries\Enums;

/** Only DeliveryService sets a status. The later modules for the rider app and returns need the ones after "rider assigned". */
enum DeliveryStatus: string
{
    case Scheduled = 'scheduled';
    case RiderAssigned = 'rider_assigned';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case DeliveredToNeighbour = 'delivered_to_neighbour';
    case Failed = 'failed';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    /** The column open_order_id has the same list. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Scheduled, self::RiderAssigned, self::OutForDelivery], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::RiderAssigned => 'Rider assigned',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::DeliveredToNeighbour => 'Delivered to neighbour',
            self::Failed => 'Failed',
            self::Returned => 'Returned to pharmacy',
            self::Cancelled => 'Cancelled',
        };
    }
}
