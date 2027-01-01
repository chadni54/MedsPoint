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
    /** The rider app will record the steps of a rider. */
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case DeliveredToNeighbour = 'delivered_to_neighbour';
    case Failed = 'failed';
    case Rescheduled = 'rescheduled';
    case ReturnStarted = 'return_started';
    case BroughtBack = 'brought_back';
    case Returned = 'returned';
}
