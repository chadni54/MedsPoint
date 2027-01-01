<?php

namespace App\Domains\Deliveries\Enums;

/** The tabs of the list. Cancelled requests are only in All. */
enum DeliveryTab: string
{
    case Scheduled = 'scheduled';
    case RiderAssigned = 'rider_assigned';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Failed = 'failed';

    /** @return list<DeliveryStatus> */
    public function statuses(): array
    {
        return match ($this) {
            self::Scheduled => [DeliveryStatus::Scheduled],
            self::RiderAssigned => [DeliveryStatus::RiderAssigned],
            self::OutForDelivery => [DeliveryStatus::OutForDelivery],
            self::Delivered => [DeliveryStatus::Delivered, DeliveryStatus::DeliveredToNeighbour],
            self::Failed => [DeliveryStatus::Failed, DeliveryStatus::Returned],
        };
    }
}
