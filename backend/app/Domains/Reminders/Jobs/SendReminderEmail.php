<?php

namespace App\Domains\Reminders\Jobs;

use App\Domains\Reminders\Services\ReminderSendService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Holds only the ID of the message. The address and the text would stay readable in the jobs
 * and failed_jobs tables.
 */
class SendReminderEmail implements ShouldQueue
{
    use Queueable;

    public int $tries;

    public int $timeout = 60;

    public function __construct(public readonly int $messageId)
    {
        $this->tries = count(config('reminders.email.retry_after')) + 1;
    }

    public function handle(ReminderSendService $service): void
    {
        $waitSeconds = $service->deliver($this->messageId, $this->attempts());

        if ($waitSeconds !== null) {
            $this->release($waitSeconds);
        }
    }

    /** Runs when the worker stopped in the middle of the last try. */
    public function failed(): void
    {
        app(ReminderSendService::class)->resultUnknown($this->messageId);
    }
}
