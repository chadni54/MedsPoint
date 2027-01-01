<?php

namespace App\Domains\Reminders\Services;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\Patients\Models\Patient;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Repositories\ReminderRepository;
use App\Domains\Reminders\Repositories\ReminderSettingsRepository;
use App\Domains\Reminders\Support\ReminderPlan;
use App\Shared\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Collection;

/** What the Patients, Orders and GP requests modules read from reminders. */
class ReminderLookup
{
    public function __construct(
        private readonly ReminderRepository $reminders,
        private readonly ReminderSettingsRepository $settings,
    ) {}

    /**
     * PAT-09: the next send date of each patient, with the records linked to them.
     *
     * @param  Collection<int, Patient>  $patients  Main records.
     * @return array<string, string> Patient ID => "YYYY-MM-DD".
     */
    public function nextDates(Collection $patients): array
    {
        $mainIds = array_combine($patients->modelKeys(), $patients->modelKeys());
        $mainIds += Patient::query()
            ->whereIn('linked_to_patient_id', $patients->modelKeys())
            ->pluck('linked_to_patient_id', 'id')
            ->all();
        $dates = [];

        foreach ($this->reminders->nextDates(array_keys($mainIds)) as $patientId => $date) {
            $mainId = $mainIds[$patientId];
            $dates[$mainId] = min($dates[$mainId] ?? $date, $date);
        }

        return $dates;
    }

    /**
     * GP-20: how many days before its end date a supply can be ordered again. This is the first
     * message of its reminder, or else what the settings would plan.
     *
     * @param  list<string>  $patientIds
     */
    public function firstDaysBefore(array $patientIds, string $medicineId, string $endDate, int $supplyDays): int
    {
        return $this->reminders->firstDaysBefore($patientIds, $medicineId, $endDate)
            ?? max(array_column(ReminderPlan::fitting($this->settings->get()->times, $supplyDays), 'days_before'));
    }

    /**
     * REM-39: locks a confirmed reminder for which the GP request is created. Call inside a
     * transaction.
     *
     * @param  list<string>  $patientIds
     */
    public function lockForGpRequest(string $id, array $patientIds): Reminder
    {
        $reminder = $this->reminders->lockOrFail($id);

        if (! in_array($reminder->patient_id, $patientIds, true) || $reminder->status !== ReminderStatus::Confirmed) {
            throw new ApiException('Record the reply of the patient first.', 409, errorCode: 'REMINDER_NOT_CONFIRMED');
        }

        if ($reminder->hasNextStep()) {
            $request = $reminder->nextGpRequest();

            throw new ApiException(
                $request instanceof GpRequest
                    ? "{$request->request_code} was already created for this reminder."
                    : 'The patient has already ordered this medicine.',
                409,
                errorCode: 'REMINDER_HAS_GP_REQUEST',
            );
        }

        return $reminder;
    }
}
