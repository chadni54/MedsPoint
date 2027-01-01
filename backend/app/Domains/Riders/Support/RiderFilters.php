<?php

namespace App\Domains\Riders\Support;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Riders\Enums\RiderType;

final readonly class RiderFilters
{
    public function __construct(
        /** The open tab. Null is "All". */
        public ?UserStatus $status = null,
        public ?string $search = null,
        public ?RiderType $type = null,
    ) {}
}
