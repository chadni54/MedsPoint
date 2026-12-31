<?php

namespace App\Domains\GpRequests\Jobs;

use App\Domains\GpRequests\Services\GpRequestSendService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Holds only the ID of the send. The email and the patient would stay readable in the jobs
 * and failed_jobs tables.
 */
class SendGpRequestEmail implements ShouldQueue
{
    use Queueable;

    public int $tries;

    public int $timeout = 60;

    public function __construct(public readonly int $sendId)
    {
        $this->tries = count(config('gp_requests.email.retry_after')) + 1;
    }

    public function handle(GpRequestSendService $service): void
    {
        $waitSeconds = $service->deliver($this->sendId, $this->attempts());

        if ($waitSeconds !== null) {
            $this->release($waitSeconds);
        }
    }

    /** Runs when the worker stopped in the middle of the last try. */
    public function failed(): void
    {
        app(GpRequestSendService::class)->resultUnknown($this->sendId);
    }
}
