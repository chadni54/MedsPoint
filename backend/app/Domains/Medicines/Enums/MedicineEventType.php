<?php

namespace App\Domains\Medicines\Enums;

enum MedicineEventType: string
{
    case Added = 'added';
    case Edited = 'edited';
}
