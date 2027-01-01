<?php

namespace App\Domains\Riders\Enums;

enum RiderType: string
{
    case InHouse = 'in_house';
    case Freelance = 'freelance';

    /** As in "Adam Price is added as a freelance rider". */
    public function inText(): string
    {
        return match ($this) {
            self::InHouse => 'an in-house rider',
            self::Freelance => 'a freelance rider',
        };
    }
}
