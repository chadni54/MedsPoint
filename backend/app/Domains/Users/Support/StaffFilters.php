<?php

namespace App\Domains\Users\Support;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Users\Enums\StaffRole;

final readonly class StaffFilters
{
    public function __construct(
        public ?string $search = null,
        public ?StaffRole $role = null,
        public ?UserStatus $status = null,
    ) {}
}
