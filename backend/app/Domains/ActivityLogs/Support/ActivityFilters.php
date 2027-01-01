<?php

namespace App\Domains\ActivityLogs\Support;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Enums\ActivityModule;

final readonly class ActivityFilters
{
    /** In place of a user ID: what Medspoint did alone. */
    public const SYSTEM = 'system';

    public function __construct(
        /** UK days, today included. */
        public int $days,
        public ?string $search = null,
        public ?string $userId = null,
        public ?ActivityModule $module = null,
        public ?ActivityAction $action = null,
    ) {}
}
