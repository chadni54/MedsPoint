<?php

namespace App\Domains\Reminders\Enums;

enum ReminderStatus: string
{
    /** Counts from the delivery date. Set only when the Deliveries module exists. */
    case WaitingDelivery = 'waiting_delivery';
    case Scheduled = 'scheduled';
    case Sent = 'sent';
    case Failed = 'failed';
    case NoReply = 'no_reply';
    case Confirmed = 'confirmed';
    case Closed = 'closed';

    /** The patient has not answered, and nobody closed it. */
    public const OPEN = [self::WaitingDelivery, self::Scheduled, self::Sent, self::Failed, self::NoReply];

    /** A reply can be recorded, and the message can be sent again. */
    public const ANSWERABLE = [self::Sent, self::Failed, self::NoReply];

    /** Messages can still be changed. */
    public const EDITABLE = [self::WaitingDelivery, self::Scheduled, self::Sent, self::Failed];

    public function label(): string
    {
        return match ($this) {
            self::WaitingDelivery => 'Starts after delivery',
            self::Scheduled => 'Scheduled',
            self::Sent => 'Email sent',
            self::Failed => 'Email failed',
            self::NoReply => 'No reply',
            self::Confirmed => 'Confirmed',
            self::Closed => 'Closed',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, self::OPEN, true);
    }
}
