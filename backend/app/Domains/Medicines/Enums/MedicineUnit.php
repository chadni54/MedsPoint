<?php

namespace App\Domains\Medicines\Enums;

/** What a quantity counts, such as 28 tablets. */
enum MedicineUnit: string
{
    case Tablets = 'tablets';
    case Capsules = 'capsules';
    case Sachets = 'sachets';
    case Inhalers = 'inhalers';
    case Patches = 'patches';
    case Suppositories = 'suppositories';
    case Injections = 'injections';
    case Packs = 'packs';
    case Millilitres = 'ml';
    case Grams = 'g';

    /** "28 tablets", but "1 tablet". */
    public function quantity(int $quantity): string
    {
        $unit = $quantity !== 1 ? $this->value : match ($this) {
            self::Patches => 'patch',
            self::Suppositories => 'suppository',
            self::Millilitres, self::Grams => $this->value,
            default => substr($this->value, 0, -1),
        };

        return "{$quantity} {$unit}";
    }
}
