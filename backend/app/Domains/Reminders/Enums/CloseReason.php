<?php

namespace App\Domains\Reminders\Enums;

enum CloseReason: string
{
    case NotNeeded = 'not_needed';
    case MedicineChanged = 'medicine_changed';
    case AlreadyOrdered = 'already_ordered';
    case PatientInactive = 'patient_inactive';
    case Removed = 'removed';
}
