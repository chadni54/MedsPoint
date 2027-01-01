<?php

namespace App\Domains\Reminders\Enums;

enum ReminderTab: string
{
    case Today = 'today';
    case Upcoming = 'upcoming';
    case NoReply = 'no_reply';
    case Confirmed = 'confirmed';
}
