<?php

namespace App\Domains\Reminders\Enums;

/** One message in the list of a reminder. */
enum TimeStatus: string
{
    case Planned = 'planned';
    case Sent = 'sent';
    case Failed = 'failed';
    case Stopped = 'stopped';
}
