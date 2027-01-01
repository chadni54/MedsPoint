<?php

namespace App\Domains\Reminders\Repositories;

use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Enums\ReminderTab;
use App\Domains\Reminders\Enums\TimeStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderMedicine;
use App\Domains\Reminders\Models\ReminderTime;
use App\Domains\Reminders\Support\ReminderFilters;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** There is no delete method on purpose: reminders are closed, never deleted. */
class ReminderRepository
{
    private const LIST = ['patient.mainRecord', 'medicines', 'times', 'messages', 'gpRequests', 'orderedGpRequest', 'orderedOrder'];

    private const DETAILS = [
        ...self::LIST, 'patient.gp', 'patient.surgery', 'patient.mainRecord.gp', 'patient.mainRecord.surgery', 'messages.sentBy',
        'order', 'createdBy', 'replyRecordedBy',
    ];

    /**
     * @param  ?list<string>  $patientIds
     * @return LengthAwarePaginator<int, Reminder>
     */
    public function page(ReminderFilters $filters, ?array $patientIds, int $page, int $perPage): LengthAwarePaginator
    {
        $query = $this->filtered($filters, $patientIds)
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, $filters),
            ));

        if ($filters->tab !== null) {
            $this->inTab($query, $filters->tab);
        }

        return $this->sorted($query, $filters->tab)
            ->orderBy('id')
            ->with(self::LIST)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * REM-27. The search text is left out, so the tabs keep their numbers while staff type. One
     * reminder can be in two tabs.
     *
     * @param  ?list<string>  $patientIds
     * @return array<string, int>
     */
    public function countByTab(ReminderFilters $filters, ?array $patientIds): array
    {
        $counts = [];

        foreach (ReminderTab::cases() as $tab) {
            $query = $this->filtered($filters, $patientIds);
            $this->inTab($query, $tab);
            $counts[$tab->value] = $query->count();
        }

        return $counts;
    }

    /**
     * REM-33: the next day after today on which a message is planned.
     *
     * @param  ?list<string>  $patientIds
     */
    public function nextDate(ReminderFilters $filters, ?array $patientIds): ?string
    {
        return ReminderTime::query()
            ->where('status', TimeStatus::Planned)
            ->where('send_date', '>', UkDate::today())
            ->whereIn('reminder_id', $this->filtered($filters, $patientIds)->whereIn('status', ReminderStatus::OPEN)->select('id'))
            ->min('send_date');
    }

    public function detailsOrFail(string $id): Reminder
    {
        return Reminder::query()->with(self::DETAILS)->findOrFail($id);
    }

    /** Call inside a transaction, before any row of the reminder is read or locked. */
    public function lockOrFail(string $id): Reminder
    {
        return Reminder::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * Locked, so call inside a transaction.
     *
     * @param  list<string>  $patientIds
     * @param  ?list<string>  $medicineKeys  Only reminders with one of these medicines.
     * @return Collection<int, Reminder>
     */
    public function lockOpen(array $patientIds, ?array $medicineKeys = null): Collection
    {
        return Reminder::query()
            ->whereIn('patient_id', $patientIds)
            ->whereIn('status', ReminderStatus::OPEN)
            ->when($medicineKeys !== null, fn (Builder $query) => $query->whereHas(
                'medicines',
                fn (Builder $medicines) => $medicines->whereIn('medicine_key', $medicineKeys),
            ))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * REM-10: the medicines in open reminders. Locked, which also reads the newest rows: an
     * ordinary read could miss a reminder that somebody else saved a moment ago.
     *
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineIds
     * @return Collection<int, ReminderMedicine>
     */
    public function lockPlannedMedicines(array $patientIds, array $medicineIds): Collection
    {
        return ReminderMedicine::query()
            ->select('reminder_medicines.*')
            ->join('reminders', 'reminders.id', '=', 'reminder_medicines.reminder_id')
            ->whereIn('reminders.patient_id', $patientIds)
            ->whereIn('reminders.status', array_column(ReminderStatus::OPEN, 'value'))
            ->whereIn('reminder_medicines.medicine_id', $medicineIds)
            ->lockForUpdate()
            ->get();
    }

    /** For a change of the messages: reads their newest state, for the same reason. */
    public function lockMessages(Reminder $reminder): void
    {
        $reminder->setRelation('times', $reminder->times()->lockForUpdate()->get());
        $reminder->setRelation('messages', $reminder->messages()->lockForUpdate()->get());
    }

    /** @return Collection<int, Reminder> Every reminder of this order, locked. */
    public function lockForOrder(string $orderId): Collection
    {
        return Reminder::query()->where('order_id', $orderId)->orderBy('id')->lockForUpdate()->get();
    }

    /** @return Collection<int, Reminder> The ones that end first come first. */
    public function ofOrder(string $orderId): Collection
    {
        return Reminder::query()->where('order_id', $orderId)->with('times')->orderBy('medicine_end_date')->orderBy('id')->get();
    }

    /** REM-17: reminders with a message that should have gone by now and is not sent yet. @return list<string> */
    public function dueIds(CarbonImmutable $now): array
    {
        return $this->dueTimes($now)
            ->whereIn('reminder_id', Reminder::query()->whereIn('status', ReminderStatus::OPEN)->select('id'))
            ->orderBy('send_date')
            ->orderBy('send_time')
            ->pluck('reminder_id')
            ->unique()
            ->values()
            ->all();
    }

    /** @return Collection<int, ReminderTime> The one that was due last comes last. */
    public function dueTimesOf(Reminder $reminder, CarbonImmutable $now): Collection
    {
        return $this->dueTimes($now)
            ->where('reminder_id', $reminder->id)
            ->orderBy('send_date')
            ->orderBy('send_time')
            ->lockForUpdate()
            ->get();
    }

    /** REM-44: every message went, and the patient did not answer yet. @return list<string> */
    public function waitingForReplyIds(): array
    {
        return Reminder::query()
            ->where('status', ReminderStatus::Sent)
            ->whereDoesntHave('times', fn (Builder $times) => $times->where('status', TimeStatus::Planned))
            ->pluck('id')
            ->all();
    }

    /**
     * @param  list<string>  $patientIds
     * @return array<string, string> Patient ID => the next planned send date.
     */
    public function nextDates(array $patientIds): array
    {
        return ReminderTime::query()
            ->toBase()
            ->join('reminders', 'reminders.id', '=', 'reminder_times.reminder_id')
            ->whereIn('reminders.patient_id', $patientIds)
            ->whereIn('reminders.status', array_column(ReminderStatus::OPEN, 'value'))
            ->where('reminder_times.status', TimeStatus::Planned->value)
            ->whereNotNull('reminder_times.send_date')
            ->groupBy('reminders.patient_id')
            ->selectRaw('reminders.patient_id, min(reminder_times.send_date) as next_date')
            ->pluck('next_date', 'patient_id')
            ->all();
    }

    /**
     * The first message of the reminder for this supply of the medicine, whatever became of it.
     *
     * @param  list<string>  $patientIds
     */
    public function firstDaysBefore(array $patientIds, string $medicineId, string $endDate): ?int
    {
        $reminder = Reminder::query()
            ->whereIn('patient_id', $patientIds)
            ->whereHas('medicines', fn (Builder $medicines) => $medicines->where('medicine_id', $medicineId)->where('end_date', $endDate))
            ->latest()
            ->with('times')
            ->first();

        return $reminder?->times->max('days_before');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $medicines
     * @param  list<array<string, mixed>>  $times
     */
    public function create(array $attributes, array $medicines, array $times): Reminder
    {
        $reminder = (new Reminder)->forceFill($attributes);
        $reminder->save();
        $this->addMedicines($reminder, $medicines);

        foreach ($times as $time) {
            $this->saveTime($reminder, null, $time);
        }

        return $reminder->refresh();
    }

    /** @param list<array<string, mixed>> $medicines Copies from the order, so old rows hold nothing new. */
    public function replaceMedicines(Reminder $reminder, array $medicines): void
    {
        $reminder->medicines()->delete();
        $this->addMedicines($reminder, $medicines);
        $reminder->unsetRelation('medicines');
    }

    /** @param array<string, mixed> $attributes */
    public function saveTime(Reminder $reminder, ?ReminderTime $time, array $attributes): void
    {
        ($time ?? new ReminderTime)->forceFill([...$attributes, 'reminder_id' => $reminder->id])->save();
        $reminder->unsetRelation('times');
    }

    /** REM-50. Returns how many messages were still planned. */
    public function stopPlanned(Reminder $reminder): int
    {
        $stopped = $reminder->times()->where('status', TimeStatus::Planned)->update(['status' => TimeStatus::Stopped]);
        $reminder->unsetRelation('times');

        return $stopped;
    }

    /** Saves the unsaved attributes and raises the version. False when somebody else saved first. */
    public function saveNextVersion(Reminder $reminder): bool
    {
        $startedFrom = $reminder->getOriginal('version');
        $reminder->forceFill(['version' => $startedFrom + 1]);

        $saved = Reminder::query()
            ->whereKey($reminder->getKey())
            ->where('version', $startedFrom)
            ->update($reminder->getDirty());

        if ($saved === 1) {
            $reminder->syncOriginal();
        }

        return $saved === 1;
    }

    /** @param list<array<string, mixed>> $medicines */
    private function addMedicines(Reminder $reminder, array $medicines): void
    {
        foreach ($medicines as $position => $medicine) {
            (new ReminderMedicine)->forceFill([...$medicine, 'reminder_id' => $reminder->id, 'position' => $position])->save();
        }
    }

    /** @return Builder<ReminderTime> Without the ones that already have an email. */
    private function dueTimes(CarbonImmutable $now): Builder
    {
        return ReminderTime::query()
            ->where('status', TimeStatus::Planned)
            ->where(fn (Builder $due) => $due
                ->where('send_date', '<', $now->toDateString())
                ->orWhere(fn (Builder $today) => $today
                    ->where('send_date', $now->toDateString())
                    ->where('send_time', '<=', $now->format('H:i:s'))))
            ->whereNotExists(fn ($messages) => $messages
                ->from('reminder_messages')
                ->whereColumn('reminder_messages.reminder_time_id', 'reminder_times.id'));
    }

    /**
     * Everything except the open tab and the search text.
     *
     * @param  ?list<string>  $patientIds
     * @return Builder<Reminder>
     */
    private function filtered(ReminderFilters $filters, ?array $patientIds): Builder
    {
        // A record of a linked patient is shown under the main record, so that one's GP counts.
        $ofGp = function (Builder $query, string $column, string $id): void {
            $query->whereIn('patient_id', Patient::query()->select('patients.id')
                ->leftJoin('patients as main', 'main.id', '=', 'patients.linked_to_patient_id')
                ->whereRaw("coalesce(main.{$column}, patients.{$column}) = ?", [$id]));
        };

        return Reminder::query()
            ->when($patientIds !== null, fn (Builder $query) => $query->whereIn('patient_id', $patientIds))
            ->when($filters->gpSurgeryId, fn (Builder $query, string $id) => $ofGp($query, 'gp_surgery_id', $id))
            ->when($filters->gpId, fn (Builder $query, string $id) => $ofGp($query, 'gp_id', $id));
    }

    /** @param Builder<Reminder> $query */
    private function inTab(Builder $query, ReminderTab $tab): void
    {
        $today = UkDate::today();
        $mustCall = fn (Builder $failed) => $failed
            ->where('status', ReminderStatus::Failed)
            ->whereIn('failure_reason', FailureReason::CALL_PATIENT);

        match ($tab) {
            // REM-29: also earlier ones that still wait for a reply or for staff.
            ReminderTab::Today => $query->where('status', '!=', ReminderStatus::Closed)->where(fn (Builder $any) => $any
                ->whereHas('times', fn (Builder $times) => $times->where('send_date', $today))
                ->orWhere('status', ReminderStatus::Sent)
                ->orWhere(fn (Builder $failed) => $failed->where('status', ReminderStatus::Failed)->whereNot($mustCall))
                ->orWhere(fn (Builder $late) => $late
                    ->where('status', ReminderStatus::Scheduled)
                    ->whereHas('times', fn (Builder $times) => $times->where('status', TimeStatus::Planned)->where('send_date', '<', $today)))),
            ReminderTab::Upcoming => $query->where(fn (Builder $any) => $any
                ->where('status', ReminderStatus::WaitingDelivery)
                ->orWhere(fn (Builder $scheduled) => $scheduled
                    ->where('status', ReminderStatus::Scheduled)
                    ->whereDoesntHave('times', fn (Builder $times) => $times->where('status', TimeStatus::Planned)->where('send_date', '<=', $today)))),
            ReminderTab::NoReply => $query->where(fn (Builder $any) => $any->where('status', ReminderStatus::NoReply)->orWhere($mustCall)),
            // One without a next step is shown however old it is. Nothing else reminds staff of it.
            ReminderTab::Confirmed => $query->where('status', ReminderStatus::Confirmed)->where(fn (Builder $any) => $any
                ->where('confirmed_at', '>=', UkDate::at($today, '00:00')->subDays(config('reminders.list.confirmed_days'))->utc())
                ->orWhere(fn (Builder $open) => $open
                    ->whereNull('ordered_order_id')
                    ->whereNull('ordered_gp_request_id')
                    ->whereDoesntHave('gpRequests'))),
        };
    }

    /**
     * @param  Builder<Reminder>  $query
     * @return Builder<Reminder>
     */
    private function sorted(Builder $query, ?ReminderTab $tab): Builder
    {
        $nextDate = ReminderTime::query()
            ->selectRaw('min(send_date)')
            ->whereColumn('reminder_id', 'reminders.id')
            ->where('status', TimeStatus::Planned);

        return match ($tab) {
            ReminderTab::Today => $query
                ->orderByRaw("case status when 'failed' then 0 when 'sent' then 1 when 'scheduled' then 2 else 3 end")
                ->orderBy('medicine_end_date'),
            ReminderTab::Upcoming => $query
                ->orderByRaw("case status when 'scheduled' then 0 else 1 end")
                ->orderBy($nextDate),
            // REM-30: the fewest days left first.
            ReminderTab::NoReply => $query->orderBy('medicine_end_date'),
            ReminderTab::Confirmed => $query->orderByDesc('confirmed_at'),
            null => $query->orderByDesc('medicine_end_date'),
        };
    }

    /** @param Builder<Reminder> $query */
    private function search(Builder $query, ReminderFilters $filters): void
    {
        $text = Str::lower(Str::squish($filters->search));

        $query->whereHas('medicines', fn (Builder $medicines) => $medicines->where(
            fn (Builder $medicine) => LikeSearch::orContains($medicine, 'medicine_key', $text),
        ));

        PatientNameSearch::orMatches($query, 'patient_id', $text);

        $digits = preg_replace('/\s/', '', $text);

        if (! $filters->searchesNhsNumber || preg_match('/\A\d+\z/', $digits) !== 1) {
            return;
        }

        $matches = fn () => Patient::query()->select('id')->where(
            fn (Builder $patient) => LikeSearch::orContains($patient, 'nhs_number', $digits),
        );

        $query->orWhereIn('patient_id', $matches())
            ->orWhereIn('patient_id', Patient::query()->select('id')->whereIn('linked_to_patient_id', $matches()));
    }
}
