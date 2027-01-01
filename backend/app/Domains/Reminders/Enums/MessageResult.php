<?php

namespace App\Domains\Reminders\Enums;

/** "delivered" is for the reports of an email supplier, which is not chosen yet. */
enum MessageResult: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';
    /** The patient answered or ordered while the email still waited. */
    case Stopped = 'stopped';

    /** The mail server accepted it. */
    public const ACCEPTED = [self::Sent, self::Delivered];
}
