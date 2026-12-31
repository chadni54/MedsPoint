<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\Patients\Models\Patient;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Two records are possible duplicates when the mobile number matches, or the name and the
 * postcode of any active address. Inactive patients count, linked records do not.
 */
class DuplicateRepository
{
    /**
     * Works for a whole page of patients in one query.
     *
     * @param  list<string>  $patientIds
     * @return Collection<string, list<string>> Patient ID => IDs of its possible duplicates.
     */
    public function forPatients(array $patientIds): Collection
    {
        if ($patientIds === []) {
            return collect();
        }

        // Two simple joins, each with its own index, instead of one join with "or".
        $sameMobile = $this->pairs($patientIds)->whereColumn('other.mobile', 'patient.mobile');

        $sameNameAndPostcode = $this->pairs($patientIds)
            ->whereColumn('other.name_key', 'patient.name_key')
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')
                ->from('patient_addresses as own_address')
                ->join('patient_addresses as other_address', 'other_address.postcode', '=', 'own_address.postcode')
                ->whereColumn('own_address.patient_id', 'patient.id')
                ->whereColumn('other_address.patient_id', 'other.id')
                ->where('own_address.is_active', true)
                ->where('other_address.is_active', true));

        return $sameMobile->union($sameNameAndPostcode)
            ->get()
            ->groupBy('patient_id')
            ->map(fn (Collection $pairs) => $pairs->pluck('other_id')->all());
    }

    /** Marks the pair as "Not a duplicate". Doing it twice changes nothing. */
    public function dismiss(Patient $one, Patient $other, User $user): void
    {
        $ids = [$one->id, $other->id];
        sort($ids);

        DB::table('patient_duplicate_dismissals')->insertOrIgnore([
            'patient_id' => $ids[0],
            'other_patient_id' => $ids[1],
            'dismissed_by' => $user->id,
            'created_at' => now(),
        ]);
    }

    /** @param list<string> $patientIds */
    private function pairs(array $patientIds): Builder
    {
        return DB::table('patients as patient')
            ->join('patients as other', 'other.id', '!=', 'patient.id')
            ->select(['patient.id as patient_id', 'other.id as other_id'])
            ->whereIn('patient.id', $patientIds)
            ->whereNull('patient.linked_to_patient_id')
            ->whereNull('other.linked_to_patient_id')
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')
                ->from('patient_duplicate_dismissals as dismissed')
                ->where(fn (Builder $pair) => $pair
                    ->where(fn (Builder $order) => $order
                        ->whereColumn('dismissed.patient_id', 'patient.id')
                        ->whereColumn('dismissed.other_patient_id', 'other.id'))
                    ->orWhere(fn (Builder $order) => $order
                        ->whereColumn('dismissed.patient_id', 'other.id')
                        ->whereColumn('dismissed.other_patient_id', 'patient.id'))));
    }
}
