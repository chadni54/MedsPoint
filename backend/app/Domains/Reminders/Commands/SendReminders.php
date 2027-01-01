<?php

namespace App\Domains\Reminders\Commands;

use App\Domains\Reminders\Services\ReminderSendService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'medspoint:send-reminders';

    protected $description = 'Send the reminders that are due, and mark the ones without a reply';

    public function handle(ReminderSendService $service): int
    {
        $service->run();

        return self::SUCCESS;
    }
}
