<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Support\EndDateGroups;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Patients\Models\Patient;
use App\Domains\Reminders\Services\ReminderLookup;

/** GP-20: a request can go from the day of the patient's first reminder for this supply. */
class ReorderWindow
{
    /** Used only when the length of the supply is unknown. */
    private const LONG_SUPPLY = 366;

    public function __construct(
        private readonly OrderLookup $orders,
        private readonly ReminderLookup $reminders,
    ) {}

    /**
     * @param  list<array{medicine_id: string, due_date: ?string}>  $rows  The medicines of one request.
     * @return array{due_date: ?string, send_from: ?string}
     */
    public function of(Patient $patient, array $rows): array
    {
        $dated = array_filter($rows, fn (array $row) => $row['due_date'] !== null);

        if ($dated === []) {
            return ['due_date' => null, 'send_from' => null];
        }

        usort($dated, fn (array $a, array $b) => $a['due_date'] <=> $b['due_date']);
        ['medicine_id' => $medicineId, 'due_date' => $endDate] = $dated[0];
        $patientIds = $patient->recordIds();
        $supply = $this->orders->lastItems($patientIds)
            ->first(fn (OrderItem $item) => $item->medicine_id === $medicineId && $item->ends_on === $endDate);

        return EndDateGroups::window($rows, $this->reminders->firstDaysBefore(
            $patientIds,
            $medicineId,
            $endDate,
            $supply?->days_of_supply ?? self::LONG_SUPPLY,
        ));
    }
}
