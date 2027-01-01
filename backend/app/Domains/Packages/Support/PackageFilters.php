<?php

namespace App\Domains\Packages\Support;

use App\Domains\Packages\Enums\PackageStatus;
use App\Domains\Packages\Enums\PackageTab;

final readonly class PackageFilters
{
    public function __construct(
        /** Null is "All". */
        public ?PackageTab $tab = null,
        public ?PackageStatus $status = null,
        public ?string $search = null,
        /** Hides packages that are delivered and older. Null shows every one. */
        public ?int $days = null,
        public ?string $orderId = null,
    ) {}
}
