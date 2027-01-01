<?php

namespace App\Domains\Settings\Enums;

/** A message that Medspoint sends to patients. Add a case only when something sends it. */
enum PatientMessage: string
{
    case ReminderToOrder = 'reminder_to_order';

    public function label(): string
    {
        return match ($this) {
            self::ReminderToOrder => 'Reminder to order',
        };
    }

    public function sentWhen(): string
    {
        return match ($this) {
            self::ReminderToOrder => 'On the days of the reminder settings, before the medicine runs out',
        };
    }
}
