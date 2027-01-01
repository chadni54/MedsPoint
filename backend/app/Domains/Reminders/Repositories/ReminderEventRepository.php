<?php

namespace App\Domains\Reminders\Repositories;

use App\Domains\Reminders\Enums\ReminderEventType;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderEvent;
use App\Models\User;

class ReminderEventRepository
{
    /**
     * @param  array<string, mixed>  $details  Never an address, an NHS number or the text of a message.
     * @param  ?User  $user  Null when the system did it.
     */
    public function record(Reminder $reminder, ReminderEventType $event, ?User $user, array $details = []): void
    {
        (new ReminderEvent)->forceFill([
            'reminder_id' => $reminder->id,
            'event' => $event,
            'details' => $details === [] ? null : $details,
            'done_by' => $user?->id,
        ])->save();
    }
}
