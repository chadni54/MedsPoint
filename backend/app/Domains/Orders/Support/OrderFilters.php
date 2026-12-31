<?php

namespace App\Domains\Orders\Support;

use App\Domains\Orders\Enums\OrderSource;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\OrderTab;

final readonly class OrderFilters
{
    public function __construct(
        /** Null is "All". */
        public ?OrderTab $tab = null,
        public ?OrderStatus $status = null,
        public ?string $search = null,
        public ?OrderSource $source = null,
        /** Hides older orders that are delivered. Null shows every one. */
        public ?int $days = null,
        public ?string $patientId = null,
    ) {}
}
