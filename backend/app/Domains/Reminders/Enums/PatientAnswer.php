<?php

namespace App\Domains\Reminders\Enums;

enum PatientAnswer: string
{
    case NeedsMedicine = 'needs_medicine';
    case NotNeeded = 'not_needed';
    case MedicineChanged = 'medicine_changed';

    /** Null when the reminder becomes Confirmed. */
    public function closeReason(): ?CloseReason
    {
        return match ($this) {
            self::NeedsMedicine => null,
            self::NotNeeded => CloseReason::NotNeeded,
            self::MedicineChanged => CloseReason::MedicineChanged,
        };
    }
}
