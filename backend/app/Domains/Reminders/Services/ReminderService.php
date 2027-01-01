<?php

namespace App\Domains\Reminders\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Services\OrderAccess;
use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Orders\Support\SupplyDates;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\PatientRepository;
use App\Domains\Patients\Services\PatientService;
use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\PatientAnswer;
use App\Domains\Reminders\Enums\ReminderEventType;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Mail\ReminderEmail;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderTime;
use App\Domains\Reminders\Repositories\ReminderRepository;
use App\Domains\Reminders\Repositories\ReminderSettingsRepository;
use App\Domains\Reminders\Support\GeneralSettings;
use App\Domains\Reminders\Support\ReminderFilters;
use App\Domains\Reminders\Support\ReminderPlan;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\UkDate;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReminderService
{
    public function __construct(
        private readonly ReminderRepository $reminders,
        private readonly ReminderSettingsRepository $settings,
        private readonly ReminderAccess $access,
        private readonly ReminderStops $stops,
        private readonly ReminderPlanner $planner,
        private readonly PatientService $patients,
        private readonly PatientRepository $patientRecords,
        private readonly OrderLookup $orders,
        private readonly ActivityRecorder $activity,
    ) {}

    /** @return LengthAwarePaginator<int, Reminder> */
    public function search(ReminderFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->reminders->page($filters, $this->patientIds($filters), $page, config('reminders.list.per_page'));
    }

    /** @return array<string, int> */
    public function tabCounts(ReminderFilters $filters): array
    {
        return $this->reminders->countByTab($filters, $this->patientIds($filters));
    }

    public function nextDate(ReminderFilters $filters): ?string
    {
        return $this->reminders->nextDate($filters, $this->patientIds($filters));
    }

    public function details(string $id): Reminder
    {
        return $this->reminders->detailsOrFail($id);
    }

    /**
     * The starting values of Add reminder: the newest supply of each medicine.
     *
     * @return array{patient: Patient, settings: GeneralSettings, rows: list<array<string, mixed>>}
     */
    public function formFor(string $patientId): array
    {
        $patient = $this->patientForReminder($patientId);

        return ['patient' => $patient, 'settings' => $this->settings->get(), 'rows' => array_values($this->supplies($patient))];
    }

    /**
     * REM-06: nothing is saved. Without times, the general settings are used.
     *
     * @param  array{patient_id?: ?string, times?: list<array{days_before: int, send_time: ?string}>, medicines: list<array{start_date: string, days_of_supply: int}>}  $input
     * @return array<string, mixed>
     */
    public function preview(array $input): array
    {
        $settings = $this->settings->get();
        $times = $input['times'] ?? $settings->times;
        $rows = [];

        foreach ($input['medicines'] as $position => $medicine) {
            $rows[] = [
                'position' => $position,
                'days_of_supply' => $medicine['days_of_supply'],
                'due_date' => SupplyDates::endsOn($medicine['start_date'], $medicine['days_of_supply']),
            ];
        }

        $groups = array_map(function (array $group) use ($times): array {
            $endDate = ReminderPlan::endDate($group);
            $dates = ReminderPlan::dates($endDate, ReminderPlan::fitting($times, ReminderPlan::supplyDays($group)), UkDate::now());

            return [
                'medicine_end_date' => $endDate,
                'medicines' => array_column($group, 'position'),
                'times' => $dates,
                'is_too_late' => ReminderPlan::isTooLate($dates),
            ];
        }, ReminderPlan::split($rows));

        return [
            'is_setup_complete' => $settings->isComplete(),
            'end_dates' => array_column($rows, 'due_date'),
            'reminders' => $groups,
            'unused_times' => ReminderPlan::unusedTimes($rows, $times),
            'message' => isset($input['patient_id']) && $groups !== []
                ? $this->messageFor($this->patients->forNewWork($input['patient_id']), $settings, $groups[0]['medicine_end_date'])
                : null,
        ];
    }

    /**
     * @param  array{patient_id: string, staff_call_days: int, times: non-empty-list<array{days_before: int, send_time: string}>, medicines: list<array{medicine_id: string, start_date: string, days_of_supply: int}>}  $input
     * @return list<Reminder> One for each group of end dates.
     */
    public function add(array $input, User $user): array
    {
        return DB::transaction(function () use ($input, $user): array {
            if (! $this->settings->get()->isComplete()) {
                throw new ApiException('Complete the reminder settings first.', 409, errorCode: 'REMINDER_SETTINGS_INCOMPLETE');
            }

            $patient = $this->patientForReminder($input['patient_id']);
            $this->patientRecords->lockOrFail($patient->id);
            // Read again: somebody may have changed the patient before the lock.
            $patient = $this->patientForReminder($patient->id);
            $rows = $this->chosenRows($input['medicines'], $this->supplies($patient));

            if (count($this->planner->withoutPlanned($patient, $rows)) < count($rows)) {
                throw $this->sameReminder();
            }

            $expected = count(ReminderPlan::split($rows));
            $created = $this->planner->create($patient, $rows, $input['times'], $input['staff_call_days'], $user);

            if ($expected === 0) {
                throw ValidationException::withMessages(['medicines' => 'A supply for 1 day gets no reminder.']);
            }

            if (count($created) < $expected) {
                throw new ApiException('A medicine ends before a message could go. Call the patient, or leave that medicine out.', 409, errorCode: 'MEDICINE_ENDED');
            }

            // One entry, also when the medicines end on different days.
            $this->activity->record(ActivityAction::RemindersAdded, $user, $this->recordOf($created[0]));

            return $created;
        }, OrderAccess::TRIES);
    }

    /**
     * REM-11: messages that were sent stay as they are.
     *
     * @param  array{staff_call_days: int, times: list<array{days_before: int, send_time: string}>, medicines?: list<array{medicine_id: string, start_date: string, days_of_supply: int}>}  $input
     */
    public function change(string $id, int $version, array $input, User $user): Reminder
    {
        // Read before the transaction, which must start with the locks to see the newest messages.
        $patientId = $this->reminders->detailsOrFail($id)->currentPatient()->id;

        return DB::transaction(function () use ($id, $version, $input, $user, $patientId): Reminder {
            // The patient first, as when a reminder is added, so that two people cannot block each other.
            $patient = $this->patientRecords->lockOrFail($patientId);
            $reminder = $this->access->lockForChange($id, $version, ReminderStatus::EDITABLE);
            $isScheduled = $reminder->status === ReminderStatus::Scheduled;
            $rows = null;

            if (isset($input['medicines'])) {
                if (! $isScheduled) {
                    throw new ApiException('A message was sent already. Only the messages that are left can be changed.', 409, errorCode: 'ALREADY_SENT');
                }

                $rows = $this->chosenRows($input['medicines'], collect($this->planner->rowsOfReminder($reminder))->keyBy('medicine_id')->all());
                $this->checkOneGroup($rows);

                if (count($this->planner->withoutPlanned($patient, $rows, $reminder)) < count($rows)) {
                    throw $this->sameReminder();
                }
            }

            $this->checkTimes($reminder, $rows ?? $this->planner->rowsOfReminder($reminder), $input['times'], $isScheduled);

            if ($this->planner->reschedule($reminder, $rows, $input['times'], $input['staff_call_days'], $user)) {
                $this->activity->record(ActivityAction::RemindersChanged, $user, $this->recordOf($reminder));
            }

            return $reminder;
        }, OrderAccess::TRIES);
    }

    /** Staff remove the whole reminder (REM-11). */
    public function close(string $id, int $version, User $user): Reminder
    {
        return DB::transaction(function () use ($id, $version, $user): Reminder {
            $reminder = $this->access->lockForChange($id, $version, ReminderStatus::OPEN);
            $this->stops->close($reminder, CloseReason::Removed, $user);
            $this->activity->record(ActivityAction::RemindersClosed, $user, $this->recordOf($reminder));

            return $reminder;
        });
    }

    /**
     * REM-36 to REM-43
     *
     * @param  array{reply_channel: string, note?: ?string}  $input
     */
    public function reply(string $id, int $version, PatientAnswer $answer, array $input, User $user): Reminder
    {
        return DB::transaction(function () use ($id, $version, $answer, $input, $user): Reminder {
            $reminder = $this->access->lockForChange($id, $version, ReminderStatus::ANSWERABLE);
            $attributes = [
                'reply_channel' => $input['reply_channel'],
                'reply_note' => $input['note'] ?? null,
                'replied_at' => now(),
                'reply_recorded_by' => $user->id,
            ];
            $reason = $answer->closeReason();

            $reason === null
                ? $this->stops->confirm($reminder, $user, ReminderEventType::ReplyRecorded, $attributes)
                : $this->stops->close($reminder, $reason, $user, $attributes);
            // Not which answer: it is about the health of the patient.
            $this->activity->record(ActivityAction::RemindersReplyRecorded, $user, $this->recordOf($reminder));

            return $reminder;
        });
    }

    private function recordOf(Reminder $reminder): ActivityRecord
    {
        return new ActivityRecord($reminder->currentPatient()->patient_code, 'reminder', $reminder->id);
    }

    /** @return array{to: ?string, subject: string, text: string} */
    public function messageFor(Patient $patient, GeneralSettings $settings, string $endDate): array
    {
        return [
            'to' => $patient->email,
            'subject' => ReminderEmail::subjectText(),
            'text' => ReminderEmail::textFor($settings, $patient->full_name, $endDate, null),
        ];
    }

    /** @return ?list<string> */
    private function patientIds(ReminderFilters $filters): ?array
    {
        return $filters->patientId === null ? null : $this->patients->profileIds($filters->patientId);
    }

    private function patientForReminder(string $id): Patient
    {
        $patient = $this->patients->forNewWork($id);

        if ($patient->prescription_type !== PrescriptionType::Repeat) {
            throw new ApiException(
                "Only Repeat patients get reminders. This is a {$patient->prescription_type->label()} patient.",
                409,
                errorCode: 'PATIENT_NOT_REPEAT',
            );
        }

        return $patient;
    }

    /** @return array<string, array<string, mixed>> Medicine ID => the row of its newest supply. */
    private function supplies(Patient $patient): array
    {
        return $this->orders->lastItems($patient->recordIds())
            ->mapWithKeys(fn (OrderItem $item) => [$item->medicine_id => $this->planner->rowOf($item, $item->order)])
            ->all();
    }

    /**
     * Only the dates come from the form. The rest comes from the order.
     *
     * @param  list<array{medicine_id: string, start_date: string, days_of_supply: int}>  $chosen
     * @param  array<string, array<string, mixed>>  $known
     * @return non-empty-list<array<string, mixed>>
     */
    private function chosenRows(array $chosen, array $known): array
    {
        $rows = [];

        foreach ($chosen as $index => $medicine) {
            $row = $known[$medicine['medicine_id']] ?? throw ValidationException::withMessages([
                "medicines.{$index}.medicine_id" => 'This patient has no order for this medicine.',
            ]);

            $rows[] = [
                ...$row,
                ...Arr::only($medicine, ['start_date', 'days_of_supply']),
                'due_date' => SupplyDates::endsOn($medicine['start_date'], $medicine['days_of_supply']),
            ];
        }

        return $rows;
    }

    /** @param list<array<string, mixed>> $rows */
    private function checkOneGroup(array $rows): void
    {
        $groups = ReminderPlan::split($rows);

        if (count($groups) !== 1 || count($groups[0]) !== count($rows)) {
            throw ValidationException::withMessages([
                'medicines' => count($groups) > 1
                    ? 'These medicines do not end within the same 7 days. Leave one out, and add another reminder for it.'
                    : 'A supply for 1 day gets no reminder.',
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array{days_before: int, send_time: string}>  $times
     */
    private function checkTimes(Reminder $reminder, array $rows, array $times, bool $isScheduled): void
    {
        $errors = [];

        foreach (ReminderPlan::unusedTimes($rows, $times) as $index) {
            $errors["times.{$index}.days_before"] = 'Enter a number smaller than the days of supply';
        }

        $done = Collection::make($reminder->times)->reject(fn (ReminderTime $time) => $this->planner->isChangeable($reminder, $time))->pluck('days_before');

        foreach ($times as $index => $time) {
            if ($done->contains($time['days_before'])) {
                $errors["times.{$index}.days_before"] = 'This reminder is already in the list.';
            }
        }

        if ($isScheduled && $times === []) {
            $errors['times'] = 'Add at least one reminder.';
        }

        if ($errors === [] && $times !== [] && ReminderPlan::isTooLate(ReminderPlan::dates(ReminderPlan::endDate($rows), $times, UkDate::now()))) {
            $errors['times'] = 'No message can go before the medicine ends. Call the patient.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function sameReminder(): ApiException
    {
        return new ApiException('This patient already has a reminder for this medicine and end date.', 409, errorCode: 'SAME_REMINDER_EXISTS');
    }
}
