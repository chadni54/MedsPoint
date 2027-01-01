<?php

namespace App\Domains\Deliveries\Enums;

enum DeliveryEventType: string
{
    case Created = 'created';
    case Edited = 'edited';
    case Cancelled = 'cancelled';
    case Listed = 'listed';
    case Unlisted = 'unlisted';
    case RiderAssigned = 'rider_assigned';
    case Reassigned = 'reassigned';
    case RiderCancelled = 'rider_cancelled';
    /** The date changed, so the rider does not have it any more. */
    case Unassigned = 'unassigned';
}
