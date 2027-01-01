<?php

namespace App\Domains\FailedDeliveries\Support;

use App\Domains\FailedDeliveries\Enums\FailureReason;
use App\Domains\FailedDeliveries\Enums\FailureStatus;

final readonly class FailureFilters
{
    public function __construct(
        /** Null is "All". */
        public ?FailureStatus $tab = null,
        public ?string $search = null,
        public ?string $riderId = null,
        public ?FailureReason $reason = null,
        /** Null is every date. */
        public ?int $days = null,
    ) {}
}
