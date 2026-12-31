<?php

namespace App\Domains\Orders\Enums;

use App\Domains\Patients\Enums\PrescriptionType;

/** "How did this order come?" It decides which fields the form has. */
enum EntryWay: string
{
    case NewFromGp = 'new_from_gp';
    case GpRepeat = 'gp_repeat';
    case MedspointRepeat = 'medspoint_repeat';

    /** @return list<OrderSource> */
    public function sources(): array
    {
        return match ($this) {
            self::NewFromGp => [OrderSource::NewFromGp],
            self::GpRepeat => [OrderSource::NhsApp, OrderSource::GpSurgery, OrderSource::GpWebsite, OrderSource::ErdBatch],
            self::MedspointRepeat => [OrderSource::Website, OrderSource::BewellApp, OrderSource::PharmacyStaff, OrderSource::Reminder],
        };
    }

    /** An eRD batch always has the type eRD, and nothing else has it. */
    public static function acceptsType(?OrderSource $source, PrescriptionType $type): bool
    {
        return ($source === OrderSource::ErdBatch) === ($type === PrescriptionType::Erd);
    }
}
