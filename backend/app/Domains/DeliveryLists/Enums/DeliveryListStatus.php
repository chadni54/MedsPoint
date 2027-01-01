<?php

namespace App\Domains\DeliveryLists\Enums;

use App\Domains\Deliveries\Enums\DeliveryStatus;

/**
 * Worked out from the deliveries of a list, never saved. The first status that fits counts.
 * DeliveryListRepository::withStatus() filters by the same rule.
 */
enum DeliveryListStatus: string
{
    case OutForDelivery = 'out_for_delivery';
    /** At least one delivery needs a rider. */
    case Scheduled = 'scheduled';
    case RiderAssigned = 'rider_assigned';
    /** Everything is finished, also when a delivery failed. */
    case Delivered = 'delivered';

    /** @param list<DeliveryStatus> $deliveries Null for a list without deliveries. */
    public static function of(array $deliveries): ?self
    {
        return match (true) {
            $deliveries === [] => null,
            in_array(DeliveryStatus::OutForDelivery, $deliveries, true) => self::OutForDelivery,
            in_array(DeliveryStatus::Scheduled, $deliveries, true) => self::Scheduled,
            in_array(DeliveryStatus::RiderAssigned, $deliveries, true) => self::RiderAssigned,
            default => self::Delivered,
        };
    }
}
