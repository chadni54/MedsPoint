<?php

namespace App\Domains\Patients\Enums;

enum ImportRowStatus: string
{
    case Ready = 'ready';
    /** A patient with this NHS number is already here. Import never changes that record. */
    case Existing = 'existing';
    case Invalid = 'invalid';
}
