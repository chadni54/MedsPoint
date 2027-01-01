<?php

namespace App\Domains\Reminders\Requests;

use App\Domains\Medicines\Services\MedicineService;
use Closure;
use Illuminate\Validation\Validator;

/** The messages and medicines that several forms share. */
trait ReminderInputRules
{
    /** @return array<string, mixed> */
    protected function timeRules(int $min = 1, bool $needsTime = true): array
    {
        return [
            'times' => ['bail', $min === 0 ? 'present' : 'required', 'array', 'list', "min:{$min}", 'max:'.config('reminders.times.max')],
            'times.*' => ['array:days_before,send_time'],
            'times.*.days_before' => ['bail', 'required', 'integer', 'min:1', 'max:'.config('reminders.times.max_days_before')],
            'times.*.send_time' => ['bail', $needsTime ? 'required' : 'nullable', 'string', 'date_format:H:i', $this->inSendingHours(...)],
        ];
    }

    /** @return array<string, mixed> */
    protected function medicineRules(bool $needsId = true): array
    {
        return [
            'medicines' => ['bail', 'required', 'array', 'list', 'min:1', 'max:'.config('reminders.medicines.max')],
            // The end date is worked out here, never sent.
            'medicines.*' => ['array:medicine_id,start_date,days_of_supply'],
            'medicines.*.medicine_id' => $needsId ? ['bail', 'required', 'string', 'uuid', 'distinct'] : ['bail', 'nullable', 'string', 'uuid'],
            'medicines.*.start_date' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'medicines.*.days_of_supply' => ['bail', 'required', 'integer', 'min:1', 'max:'.config('reminders.medicines.max_days_of_supply')],
        ];
    }

    /** @return list<mixed> */
    protected function staffCallRules(): array
    {
        return ['bail', 'required', 'integer', 'min:1', 'max:'.config('reminders.times.max_staff_call_days')];
    }

    /** The first one is fine. Each later one with the same number gets the error. */
    protected function refuseRepeatedDays(Validator $validator): void
    {
        $seen = [];

        foreach ($this->typedList('times', $validator) as $index => $time) {
            $days = is_array($time) ? ($time['days_before'] ?? null) : null;

            if (! is_numeric($days)) {
                continue;
            }

            if (in_array((int) $days, $seen, true)) {
                $validator->errors()->add("times.{$index}.days_before", 'This reminder is already in the list.');
            }

            $seen[] = (int) $days;
        }
    }

    /** @return array<int, mixed> Empty when the list itself was refused, such as one with a million rows. */
    protected function typedList(string $field, Validator $validator): array
    {
        $list = $this->input($field);

        return is_array($list) && ! $validator->errors()->has($field) ? $list : [];
    }

    /** @return array<string, string> "Omeprazole 20 mg: enter the days of supply, 1 or more" */
    protected function medicineNames(): array
    {
        $typed = is_array($this->input('medicines')) ? array_slice($this->input('medicines'), 0, config('reminders.medicines.max'), true) : [];
        $ids = array_map(fn (mixed $row) => is_array($row) && is_string($row['medicine_id'] ?? null) ? $row['medicine_id'] : null, $typed);
        $known = app(MedicineService::class)->findMany(array_values(array_unique(array_filter($ids))));
        $names = [];

        foreach ($ids as $index => $id) {
            foreach (['start_date', 'days_of_supply'] as $field) {
                $names["medicines.{$index}.{$field}"] = ($id === null ? null : $known->get($id))?->label() ?? 'Medicine '.((int) $index + 1);
            }
        }

        return $names;
    }

    /** @return array<string, string> */
    protected function sharedMessages(): array
    {
        return [
            'times.max' => 'Use '.config('reminders.times.max').' reminders or fewer.',
            'times.*' => 'Add at least one reminder.',
            'times.*.days_before.max' => 'Use '.config('reminders.times.max_days_before').' days or fewer.',
            'times.*.days_before.*' => 'Enter the number of days, 1 or more.',
            'times.*.send_time.required' => 'Enter the time to send the reminder.',
            'times.*.send_time.*' => 'Enter the time to send the reminder.',
            'staff_call_days.max' => 'Use '.config('reminders.times.max_staff_call_days').' days or fewer.',
            'staff_call_days.*' => 'Enter the number of days, 1 or more.',
            'count_from.*' => 'Delivery date can be chosen when Medspoint records deliveries.',
            'medicines.max' => 'Select '.config('reminders.medicines.max').' medicines or fewer.',
            'medicines.required' => 'Select at least one medicine.',
            'medicines.min' => 'Select at least one medicine.',
            'medicines.*.medicine_id.distinct' => 'This medicine is selected twice.',
            'medicines.*.medicine_id.*' => 'Select a medicine.',
            'medicines.*.start_date.required' => 'Enter the start date.',
            'medicines.*.start_date.*' => ':attribute: enter a valid start date',
            'medicines.*.days_of_supply.max' => ':attribute: use '.config('reminders.medicines.max_days_of_supply').' days or fewer',
            'medicines.*.days_of_supply.*' => ':attribute: enter the days of supply, 1 or more',
        ];
    }

    /** @return list<array{days_before: int, send_time: ?string}> */
    protected function cleanTimes(array $times): array
    {
        return array_map(fn (array $time) => [
            'days_before' => (int) $time['days_before'],
            'send_time' => $time['send_time'] ?? null,
        ], $times);
    }

    /** @return list<array<string, mixed>> */
    protected function cleanMedicines(array $medicines): array
    {
        return array_map(fn (array $medicine) => [...$medicine, 'days_of_supply' => (int) $medicine['days_of_supply']], $medicines);
    }

    /** UK time. Between these hours no clock change skips or repeats an hour. */
    private function inSendingHours(string $attribute, mixed $value, Closure $fail): void
    {
        $earliest = config('reminders.times.earliest');
        $latest = config('reminders.times.latest');

        if ($value < $earliest || $value > $latest) {
            $fail("Choose a time from {$earliest} to {$latest}.");
        }
    }
}
