<?php

namespace App\Domains\GpRequests\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case EmailFailed = 'email_failed';
    case Approved = 'approved';
    case PartlyApproved = 'partly_approved';
    case Rejected = 'rejected';

    /** Still waiting for staff or the GP. */
    public const UNDECIDED = [self::Pending, self::Sent, self::EmailFailed];

    /** The GP rejected at least one medicine. */
    public const WITH_REJECTION = [self::Rejected, self::PartlyApproved];

    /** An order can be entered. */
    public const WITH_APPROVAL = [self::Approved, self::PartlyApproved];

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Sent => 'Sent',
            self::EmailFailed => 'Email failed',
            self::Approved => 'Approved',
            self::PartlyApproved => 'Partly approved',
            self::Rejected => 'Rejected',
        };
    }

    public function isDecided(): bool
    {
        return ! in_array($this, self::UNDECIDED, true);
    }

    public function canBeSent(): bool
    {
        return $this === self::Pending || $this === self::EmailFailed;
    }

    public function hasRejection(): bool
    {
        return in_array($this, self::WITH_REJECTION, true);
    }

    /** @param list<ItemDecision> $decisions One for each medicine. */
    public static function fromDecisions(array $decisions): self
    {
        $rejected = count(array_filter($decisions, fn (ItemDecision $decision) => $decision === ItemDecision::Rejected));

        return match ($rejected) {
            0 => self::Approved,
            count($decisions) => self::Rejected,
            default => self::PartlyApproved,
        };
    }
}
