<?php

namespace App\Domains\Patients\Support;

use App\Domains\Patients\Models\Patient;
use Illuminate\Database\Eloquent\Collection;

/** One patient as staff see it: the main record, the records linked to it and possible duplicates. */
final readonly class PatientProfile
{
    /**
     * @param  Collection<int, Patient>  $linkedRecords
     * @param  Collection<int, Patient>  $possibleDuplicates
     */
    public function __construct(
        public Patient $patient,
        public Collection $linkedRecords,
        public Collection $possibleDuplicates,
    ) {}
}
