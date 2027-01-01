<?php

namespace App\Domains\Patients\Enums;

enum GpSurgeryEventType: string
{
    case SurgeryAdded = 'surgery_added';
    case SurgeryEdited = 'surgery_edited';
    case GpAdded = 'gp_added';
    case GpEdited = 'gp_edited';
}
