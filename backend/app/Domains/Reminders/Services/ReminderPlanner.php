<?php

namespace App\Domains\Reminders\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\PatientRepository;
use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\CountFrom;
use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\ReminderEventType;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Enums\TimeStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderMedicine;
use App\Domains\Reminders\Models\ReminderTime;
use App\Domains\Reminders\Repositories\ReminderEventRepository;
use App\Domains\Reminders\Repositories\ReminderRepository;
use App\Domains\Reminders\Repositories\ReminderSettingsRepository;
use App\Domains\Reminders\Support\ReminderPlan;
use App\Models\User;
use App\Shared\Support\UkDate;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Creates and moves reminders. The Orders module calls it, so it uses no service of Orders or
 * Patients that needs reminders. Every method works inside the transaction of the caller.
 *
 * A row is one medicine: the columns of reminder_medicines, with "due_date" for its end date.
 */
class ReminderPlanner
{
    public function __construct(
        private readonly ReminderRepository $reminders,
        private readonly ReminderEventRepository $events,
        private readonly ReminderSettingsRepository $settings,
        private readonly ReminderAccess $access,
        private readonly ReminderStops $stops,
        private readonly OrderedMedicines $ordered,
        private readonly PatientRepository $patients,
    ) {}

    /** REM-01 and REM-45. Call it after a new order was saved. */
    public function orderSaved(Order $order, User $user): void
    {
        $this->stops->endOrdered($order->patient->recordIds(), $order->items->pluck('medicine_key')->all(), $user);
        $this->planFor($order, $user);
    }

    /**
     * REM-07. Staff may have changed the messages of a reminder by hand, so those stay.
     *
     * @param  bool  $wantsNew  Staff ticked the reminder box, or made it a Repeat order, just now.
     */
    public function orderEdited(Order $order, bool $wantsNew, User $user): void
    {
        $order->load(['items', 'patient']);
        $this->stops->endOrdered($order->patient->recordIds(), $order->items->pluck('medicine_key')->all(), $user);

        $all = $this->reminders->lockForOrder($order->id);
        $open = $all->filter(fn (Reminder $reminder) => $reminder->status->isOpen())->values();

        if (! $this->isWanted($order)) {
            $open->each(fn (Reminder $reminder) => $this->stops->close($reminder, CloseReason::Removed, $user));

            return;
        }

        // Staff removed the reminder, or the patient answered. Neither is undone by an edit.
        if ($all->isNotEmpty() && $open->isEmpty() && ! $wantsNew) {
            return;
        }

        $groups = ReminderPlan::split($this->rowsOf($order));

        foreach ($open as $reminder) {
            $index = $this->matchingGroup($reminder, $groups);

            if ($index === null) {
                $this->stops->close($reminder, CloseReason::MedicineChanged, $user);

                continue;
            }

            $reminder->forceFill(['patient_id' => $order->patient_id]);
            $this->reschedule($reminder, $groups[$index], $this->plannedTimes($reminder), $reminder->staff_call_days, $user);
            unset($groups[$index]);
        }

        $this->planFor($order, $user, Arr::flatten(array_map(fn (array $group) => array_column($group, 'medicine_id'), $groups)));
    }

    /**
     * The reminders that the general settings give this order.
     *
     * @param  ?list<string>  $onlyMedicineIds
     * @return list<Reminder>
     */
    public function planFor(Order $order, ?User $user, ?array $onlyMedicineIds = null): array
    {
        $settings = $this->settings->get();

        if (! $settings->isComplete() || ! $this->isWanted($order)) {
            return [];
        }

        // Locked, so that two people cannot plan the same supply, and the patient cannot become
        // inactive in between (REM-10, REM-25).
        $patient = $this->patients->lockOrFail($order->currentPatient()->id);

        if (! $patient->isActive()) {
            return [];
        }

        $rows = $this->withoutPlanned($patient, $this->notOrderedAgain($order));

        if ($onlyMedicineIds !== null) {
            $rows = array_filter($rows, fn (array $row) => in_array($row['medicine_id'], $onlyMedicineIds, true));
        }

        return $this->create($patient, array_values($rows), $settings->times, $settings->row->staff_call_days, $user);
    }

    /**
     * One reminder for each group. A group whose medicine ends before a message could go gets none.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  non-empty-list<array{days_before: int, send_time: string}>  $times
     * @return list<Reminder>
     */
    public function create(Patient $patient, array $rows, array $times, int $staffCallDays, ?User $user): array
    {
        $created = [];

        foreach (ReminderPlan::split($rows) as $group) {
            $endDate = ReminderPlan::endDate($group);
            $dates = ReminderPlan::dates($endDate, ReminderPlan::fitting($times, ReminderPlan::supplyDays($group)), UkDate::now());

            if (ReminderPlan::isTooLate($dates)) {
                continue;
            }

            $reminder = $this->reminders->create([
                'patient_id' => $patient->id,
                // The newest one, so that only an order after it counts as ordered again.
                'order_id' => collect($group)->sortByDesc('order_number')->first()['order_id'],
                'count_from' => CountFrom::MedicineStart,
                'staff_call_days' => $staffCallDays,
                'medicine_end_date' => $endDate,
                'status' => ReminderStatus::Scheduled,
                'created_by' => $user?->id,
            ], array_map($this->medicineOf(...), $group), array_map($this->timeOf(...), $dates));

            $this->events->record($reminder, ReminderEventType::Created, $user, $this->summary($reminder));
            $created[] = $reminder;
        }

        return $created;
    }

    /**
     * Changes the messages that are not sent yet, and the medicines when they are given. The
     * caller has locked the reminder.
     *
     * @param  ?non-empty-list<array<string, mixed>>  $rows
     * @param  list<array{days_before: int, send_time: string}>  $times
     * @return bool False when nothing is different.
     */
    public function reschedule(Reminder $reminder, ?array $rows, array $times, int $staffCallDays, ?User $user): bool
    {
        $this->reminders->lockMessages($reminder);
        $before = $this->summary($reminder);

        if ($rows !== null) {
            $this->reminders->replaceMedicines($reminder, array_map($this->medicineOf(...), $rows));
        }

        $rows ??= $this->rowsOfReminder($reminder);
        $endDate = ReminderPlan::endDate($rows);
        $dates = $times === [] ? [] : ReminderPlan::dates($endDate, ReminderPlan::fitting($times, ReminderPlan::supplyDays($rows)), UkDate::now());
        $current = $reminder->times->keyBy('days_before');

        // Removed messages are kept as stopped, and used again when staff add the same days back.
        foreach ($current as $daysBefore => $time) {
            if ($this->isChangeable($reminder, $time) && ! in_array($daysBefore, array_column($dates, 'days_before'), true)) {
                $this->reminders->saveTime($reminder, $time, ['status' => TimeStatus::Stopped]);
            }
        }

        foreach ($dates as $date) {
            $time = $current->get($date['days_before']);

            if ($time === null || $this->isChangeable($reminder, $time)) {
                $this->reminders->saveTime($reminder, $time, $this->timeOf($date));
            }
        }

        $reminder->forceFill(['medicine_end_date' => $endDate, 'staff_call_days' => $staffCallDays]);
        $this->access->save($reminder);
        $after = $this->summary($reminder);

        if ($before !== $after) {
            $this->events->record($reminder, ReminderEventType::DateChanged, $user, ['old' => $before, 'new' => $after]);
        }

        if ($reminder->status === ReminderStatus::Scheduled && ReminderPlan::isTooLate($dates)) {
            $this->stops->handToStaff($reminder, FailureReason::MedicineEnded, $user);
        }

        return $before !== $after;
    }

    /** A message without an email yet. */
    public function isChangeable(Reminder $reminder, ReminderTime $time): bool
    {
        return in_array($time->status, [TimeStatus::Planned, TimeStatus::Stopped], true)
            && ! $reminder->messages->contains('reminder_time_id', $time->id);
    }

    /** @return array<string, mixed> The row of one medicine of an order. */
    public function rowOf(OrderItem $item, Order $order): array
    {
        return [
            ...$item->only(['medicine_id', 'medicine_name', 'strength', 'medicine_key', 'quantity', 'quantity_unit', 'start_date', 'days_of_supply']),
            'due_date' => $item->ends_on,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
        ];
    }

    /** @return non-empty-list<array<string, mixed>> */
    public function rowsOfReminder(Reminder $reminder): array
    {
        return $reminder->medicines->map(fn (ReminderMedicine $medicine) => [
            ...$medicine->only(['medicine_id', 'medicine_name', 'strength', 'medicine_key', 'quantity', 'quantity_unit', 'start_date', 'days_of_supply']),
            'due_date' => $medicine->end_date,
        ])->all();
    }

    /**
     * REM-10: without the medicines that already have an open reminder for the same end date.
     *
     * @template T of array<string, mixed>
     *
     * @param  list<T>  $rows
     * @return list<T>
     */
    public function withoutPlanned(Patient $patient, array $rows, ?Reminder $except = null): array
    {
        $planned = $this->reminders->lockPlannedMedicines($patient->recordIds(), array_column($rows, 'medicine_id'))
            ->reject(fn (ReminderMedicine $medicine) => $medicine->reminder_id === $except?->id)
            ->map(fn (ReminderMedicine $medicine) => "{$medicine->medicine_id} {$medicine->end_date}")
            ->all();

        return array_values(array_filter($rows, fn (array $row) => ! in_array("{$row['medicine_id']} {$row['due_date']}", $planned, true)));
    }

    /** REM-02: only a Repeat order, and only when staff ticked the box. */
    private function isWanted(Order $order): bool
    {
        return $order->set_reminder && $order->prescription_type === PrescriptionType::Repeat;
    }

    /** @return list<array<string, mixed>> */
    private function rowsOf(Order $order): array
    {
        return $order->items->map(fn (OrderItem $item) => $this->rowOf($item, $order))->all();
    }

    /** @return list<array<string, mixed>> */
    private function notOrderedAgain(Order $order): array
    {
        $found = $this->ordered->find($order->patient->recordIds(), $order->items->pluck('medicine_key')->all(), $order, $order->created_at);

        return array_values(array_filter($this->rowsOf($order), fn (array $row) => ! in_array($row['medicine_key'], $found['keys'], true)));
    }

    /**
     * The group with the most medicines of this reminder.
     *
     * @param  array<int, list<array<string, mixed>>>  $groups
     */
    private function matchingGroup(Reminder $reminder, array $groups): ?int
    {
        $ids = $reminder->medicines->pluck('medicine_id')->all();

        return Collection::make($groups)
            ->map(fn (array $group) => count(array_intersect(array_column($group, 'medicine_id'), $ids)))
            ->filter()
            ->sortDesc()
            ->keys()
            ->first();
    }

    /** @return list<array{days_before: int, send_time: string}> */
    private function plannedTimes(Reminder $reminder): array
    {
        return $reminder->times
            ->filter(fn (ReminderTime $time) => $time->status === TimeStatus::Planned && $this->isChangeable($reminder, $time))
            ->map(fn (ReminderTime $time) => ['days_before' => $time->days_before, 'send_time' => $time->send_time])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> The columns of reminder_medicines. */
    private function medicineOf(array $row): array
    {
        return [...Arr::except($row, ['due_date', 'order_id', 'order_number']), 'end_date' => $row['due_date']];
    }

    /** @return array<string, mixed> The columns of reminder_times. */
    private function timeOf(array $date): array
    {
        return [
            'days_before' => $date['days_before'],
            'send_time' => $date['send_time'],
            'send_date' => $date['sends_on'] ?? $date['send_date'],
            'status' => $date['sends_on'] === null ? TimeStatus::Stopped : TimeStatus::Planned,
        ];
    }

    /** @return array<string, mixed> For the history. */
    private function summary(Reminder $reminder): array
    {
        return [
            'medicines' => $reminder->medicines->map(
                fn (ReminderMedicine $medicine) => "{$medicine->label()}, {$medicine->days_of_supply} days from {$medicine->start_date}",
            )->all(),
            'medicine_end_date' => $reminder->medicine_end_date,
            'times' => $reminder->times
                ->filter(fn (ReminderTime $time) => $time->status === TimeStatus::Planned)
                ->map(fn (ReminderTime $time) => "{$time->days_before} days before: {$time->send_date} {$time->send_time}")
                ->values()
                ->all(),
            'staff_call_days' => $reminder->staff_call_days,
        ];
    }
}
