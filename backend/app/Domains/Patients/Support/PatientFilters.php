<?php

namespace App\Domains\Patients\Support;

use App\Domains\Patients\Enums\PatientStatus;
use App\Domains\Patients\Enums\PrescriptionType;

/** The search and filters shared by the list and the export. */
final readonly class PatientFilters
{
    public function __construct(
        public ?string $search = null,
        public ?PrescriptionType $prescriptionType = null,
        public ?string $gpSurgeryId = null,
        public ?string $gpId = null,
        public ?PatientStatus $status = null,
        // False for people who see only the last 4 digits. Otherwise they could find a
        // number by trying digits.
        public bool $searchesNhsNumber = false,
    ) {}

    /** @return array<string, string> Only the ones that were used. */
    public function toArray(): array
    {
        return array_filter([
            'search' => $this->search,
            'prescription_type' => $this->prescriptionType?->value,
            'gp_surgery_id' => $this->gpSurgeryId,
            'gp_id' => $this->gpId,
            'status' => $this->status?->value,
        ], fn (?string $value) => $value !== null);
    }
}
