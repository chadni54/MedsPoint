<?php

namespace App\Domains\Reminders\Enums;

enum ReminderEventType: string
{
    case Created = 'created';
    case DateChanged = 'date_changed';
    case Sent = 'sent';
    case Failed = 'failed';
    case Stopped = 'stopped';
    case NoReply = 'no_reply';
    case ReplyRecorded = 'reply_recorded';
    case Confirmed = 'confirmed';
    case Closed = 'closed';
}
