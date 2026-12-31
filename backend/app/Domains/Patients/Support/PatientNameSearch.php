<?php

namespace App\Domains\Patients\Support;

use App\Domains\Patients\Models\Patient;
use App\Shared\Support\LikeSearch;
use Illuminate\Database\Eloquent\Builder;

/** Finds the records of other modules by the name or ID of their patient. */
class PatientNameSearch
{
    /**
     * A record of a linked patient is shown under the main record, so that name finds it too.
     *
     * @param  Builder<*>  $query
     * @param  literal-string  $column  Never user input.
     */
    public static function orMatches(Builder $query, string $column, string $text): void
    {
        $matches = fn () => Patient::query()->select('id')->where(function (Builder $patient) use ($text): void {
            LikeSearch::orContains($patient, 'name_key', $text);
            LikeSearch::orContains($patient, 'patient_code', $text);
        });

        $query->orWhereIn($column, $matches())
            ->orWhereIn($column, Patient::query()->select('id')->whereIn('linked_to_patient_id', $matches()));
    }
}
