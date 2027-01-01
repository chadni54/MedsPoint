<?php

namespace App\Domains\Medicines\Enums;

/** What the medicine is. Its unit is what a quantity counts: an oral solution is counted in ml. */
enum DosageForm: string
{
    case Tablet = 'tablet';
    case GastroResistantTablet = 'gastro_resistant_tablet';
    case ModifiedReleaseTablet = 'modified_release_tablet';
    case Capsule = 'capsule';
    case GastroResistantCapsule = 'gastro_resistant_capsule';
    case ModifiedReleaseCapsule = 'modified_release_capsule';
    case OralSolution = 'oral_solution';
    case OralSuspension = 'oral_suspension';
    case Powder = 'powder';
    case Inhaler = 'inhaler';
    case Patch = 'patch';
    case Suppository = 'suppository';
    case Injection = 'injection';
    case Cream = 'cream';
    case Ointment = 'ointment';
    case Gel = 'gel';
    case Drops = 'drops';
    case Spray = 'spray';
    case Other = 'other';

    /** "gastro-resistant tablet" */
    public function label(): string
    {
        return match ($this) {
            self::GastroResistantTablet => 'gastro-resistant tablet',
            self::ModifiedReleaseTablet => 'modified-release tablet',
            self::GastroResistantCapsule => 'gastro-resistant capsule',
            self::ModifiedReleaseCapsule => 'modified-release capsule',
            self::Other => 'other form',
            default => str_replace('_', ' ', $this->value),
        };
    }

    /** MED-13. Anything can be counted in packs. The website has the same list. */
    public function fits(MedicineUnit $unit): bool
    {
        return $unit === MedicineUnit::Packs || $this === self::Other || in_array($unit, match ($this) {
            self::Tablet, self::GastroResistantTablet, self::ModifiedReleaseTablet => [MedicineUnit::Tablets],
            self::Capsule, self::GastroResistantCapsule, self::ModifiedReleaseCapsule => [MedicineUnit::Capsules],
            self::OralSolution, self::OralSuspension => [MedicineUnit::Millilitres, MedicineUnit::Sachets],
            self::Powder => [MedicineUnit::Sachets, MedicineUnit::Grams],
            self::Inhaler => [MedicineUnit::Inhalers],
            self::Patch => [MedicineUnit::Patches],
            self::Suppository => [MedicineUnit::Suppositories],
            self::Injection => [MedicineUnit::Injections, MedicineUnit::Millilitres],
            self::Cream, self::Ointment, self::Gel => [MedicineUnit::Grams, MedicineUnit::Sachets],
            self::Drops, self::Spray => [MedicineUnit::Millilitres],
        }, true);
    }
}
