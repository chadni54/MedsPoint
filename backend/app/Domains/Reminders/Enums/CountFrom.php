<?php

namespace App\Domains\Reminders\Enums;

enum CountFrom: string
{
    case MedicineStart = 'medicine_start';
    case Delivery = 'delivery';

    /** @return list<self> Delivery needs the Deliveries module: without it the reminder would wait for ever. */
    public static function available(): array
    {
        return [self::MedicineStart];
    }
}
