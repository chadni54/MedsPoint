<?php

namespace App\Domains\Patients\Enums;

enum PrescriptionType: string
{
    case OneOff = 'one_off';
    case Repeat = 'repeat';
    case Erd = 'erd';

    public function label(): string
    {
        return match ($this) {
            self::OneOff => 'One-off',
            self::Repeat => 'Repeat',
            self::Erd => 'eRD',
        };
    }
}
