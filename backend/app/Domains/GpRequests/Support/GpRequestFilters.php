<?php

namespace App\Domains\GpRequests\Support;

use App\Domains\GpRequests\Enums\RequestSource;
use App\Domains\GpRequests\Enums\RequestStatus;

final readonly class GpRequestFilters
{
    public function __construct(
        /** The open tab. Null is "All". */
        public ?RequestStatus $status = null,
        public ?string $search = null,
        public ?string $gpSurgeryId = null,
        public ?string $gpId = null,
        public ?RequestSource $source = null,
        /** Hides older requests that are decided. Null shows every one. */
        public ?int $days = null,
        public ?string $patientId = null,
    ) {}
}
