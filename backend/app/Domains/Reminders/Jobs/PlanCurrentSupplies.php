<?php

namespace App\Domains\Reminders\Jobs;

use App\Domains\Reminders\Services\CurrentSupplies;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** REM-49: after the settings are completed. It can run twice: a planned order is left alone. */
class PlanCurrentSupplies implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public function handle(CurrentSupplies $supplies): void
    {
        $supplies->plan();
    }
}
