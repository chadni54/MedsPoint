<?php

namespace App\Domains\Returns\Support;

use App\Domains\Returns\Enums\ReturnStatus;

final readonly class ReturnFilters
{
    public function __construct(
        /** Null is "All". */
        public ?ReturnStatus $tab = null,
        public ?string $search = null,
        public ?string $riderId = null,
        /** Null is every date. */
        public ?int $days = null,
    ) {}
}
