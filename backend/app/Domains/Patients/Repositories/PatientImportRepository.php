<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Patients\Enums\ExportFormat;
use App\Domains\Patients\Models\Patient;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PatientImportRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /** Call inside a transaction. Who imported, when and how many. The file and its name are not kept. */
    public function record(User $user, ExportFormat $format, int $rowCount, int $addedCount): void
    {
        DB::table('patient_imports')->insert([
            'user_id' => $user->id,
            'format' => $format->value,
            'row_count' => $rowCount,
            'added_count' => $addedCount,
            'created_at' => now(),
        ]);
        $this->activity->record(ActivityAction::PatientsImported, $user, new ActivityRecord($addedCount === 1 ? '1 patient' : "{$addedCount} patients"));
    }

    /**
     * @param  list<string>  $nhsNumbers
     * @return Collection<string, string> NHS number => patient code. Linked records count too.
     */
    public function codesByNhsNumber(#[\SensitiveParameter] array $nhsNumbers): Collection
    {
        return Patient::query()->whereIn('nhs_number', $nhsNumbers)->pluck('patient_code', 'nhs_number');
    }

    /**
     * The same rule as DuplicateRepository, for people who are not saved yet.
     *
     * @param  list<string>  $mobiles
     * @return Collection<string, Collection<int, string>> Mobile => patient codes.
     */
    public function codesByMobile(#[\SensitiveParameter] array $mobiles): Collection
    {
        return Patient::query()
            ->whereNull('linked_to_patient_id')
            ->whereIn('mobile', $mobiles)
            ->orderBy('code_number')
            ->get(['mobile', 'patient_code'])
            ->groupBy('mobile')
            ->map(fn (Collection $patients) => $patients->pluck('patient_code'));
    }

    /**
     * @param  list<string>  $nameKeys
     * @return Collection<string, Collection<int, string>> "name|postcode" => patient codes.
     */
    public function codesByNameAndPostcode(#[\SensitiveParameter] array $nameKeys): Collection
    {
        return Patient::query()
            ->join('patient_addresses', 'patient_addresses.patient_id', '=', 'patients.id')
            ->whereNull('linked_to_patient_id')
            ->where('patient_addresses.is_active', true)
            ->whereIn('name_key', $nameKeys)
            ->orderBy('code_number')
            ->get(['name_key', 'postcode', 'patient_code'])
            ->groupBy(fn (Patient $patient) => "{$patient->name_key}|{$patient->postcode}")
            ->map(fn (Collection $patients) => $patients->pluck('patient_code'));
    }
}
