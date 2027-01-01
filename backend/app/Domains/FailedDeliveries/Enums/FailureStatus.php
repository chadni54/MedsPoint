<?php

namespace App\Domains\FailedDeliveries\Enums;

use App\Domains\FailedDeliveries\Models\DeliveryFailure;

/**
 * Not saved: it is worked out from the attempt and its return. of() and SQL are the same rule,
 * and a test compares them.
 */
enum FailureStatus: string
{
    case NeedsReview = 'needs_review';
    case Returning = 'returning';
    case Rescheduled = 'rescheduled';
    /** The package is back. The attempt is then in Returns, and not in the list of failed deliveries. */
    case Returned = 'returned';

    /** Needs a left join with delivery_returns. */
    public const SQL = "case
        when delivery_returns.id is not null and delivery_returns.confirmed_at is null then 'returning'
        when delivery_failures.rescheduled_at is not null then 'rescheduled'
        when delivery_returns.id is not null then 'returned'
        else 'needs_review' end";

    public static function of(DeliveryFailure $failure): self
    {
        $return = $failure->packageReturn;

        return match (true) {
            $return !== null && $return->confirmed_at === null => self::Returning,
            $failure->rescheduled_at !== null => self::Rescheduled,
            $return !== null => self::Returned,
            default => self::NeedsReview,
        };
    }

    public function canBeRescheduled(): bool
    {
        return in_array($this, [self::NeedsReview, self::Returned], true);
    }
}
