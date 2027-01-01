<?php

namespace App\Domains\Reminders\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderAccess;
use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Reminders\Repositories\ReminderRepository;
use App\Domains\Reminders\Support\ReminderPlan;
use App\Shared\Support\UkDate;
use Illuminate\Support\Facades\DB;

/** REM-49: the supplies that patients have at the moment the settings become complete. */
class CurrentSupplies
{
    public function __construct(
        private readonly OrderLookup $orders,
        private readonly OrderedMedicines $ordered,
        private readonly ReminderRepository $reminders,
        private readonly ReminderPlanner $planner,
    ) {}

    /**
     * What staff must know before they save: some patients get an email at the next send time.
     *
     * @param  non-empty-list<array{days_before: int, send_time: string}>  $times
     * @return array{patients: int, patients_emailed_next: int}
     */
    public function count(array $times): array
    {
        $patients = [];
        $emailedNext = [];
        $now = UkDate::now();

        foreach ($this->orders->currentRepeats() as $order) {
            $patient = $order->currentPatient();

            if (! $patient->isActive() || $this->reminders->ofOrder($order->id)->isNotEmpty()) {
                continue;
            }

            $keys = $order->items->pluck('medicine_key')->all();
            $ordered = $this->ordered->find($patient->recordIds(), $keys, $order, $order->created_at)['keys'];
            $rows = $order->items
                ->reject(fn ($item) => in_array($item->medicine_key, $ordered, true))
                ->map(fn ($item) => $this->planner->rowOf($item, $order))
                ->values()
                ->all();

            foreach (ReminderPlan::split($rows) as $group) {
                $dates = ReminderPlan::dates(
                    ReminderPlan::endDate($group),
                    ReminderPlan::fitting($times, ReminderPlan::supplyDays($group)),
                    $now,
                );

                if (ReminderPlan::isTooLate($dates)) {
                    continue;
                }

                $patients[$patient->id] = true;

                if (array_filter($dates, fn (array $date) => $date['date_passed'] && $date['sends_on'] !== null) !== []
                    && $patient->email !== null && $patient->reminders_allowed) {
                    $emailedNext[$patient->id] = true;
                }
            }
        }

        return ['patients' => count($patients), 'patients_emailed_next' => count($emailedNext)];
    }

    public function plan(): void
    {
        foreach ($this->orders->currentRepeats() as $order) {
            DB::transaction(function () use ($order): void {
                // An order that had a reminder, also a closed one, was planned before.
                if ($this->reminders->lockForOrder($order->id)->isEmpty()) {
                    $this->planner->planFor($order, null);
                }
            }, OrderAccess::TRIES);
        }
    }
}
