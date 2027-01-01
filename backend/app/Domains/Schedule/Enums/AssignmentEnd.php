<?php

namespace App\Domains\Schedule\Enums;

/** Why a rider does not have a delivery any more. */
enum AssignmentEnd: string
{
    case Reassigned = 'reassigned';
    case RiderCancelled = 'rider_cancelled';
    case DateChanged = 'date_changed';
    /** The delivery failed, and staff planned it again. */
    case Rescheduled = 'rescheduled';
}
