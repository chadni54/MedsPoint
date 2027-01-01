<?php

namespace App\Domains\Reminders\Requests;

use App\Domains\Orders\Support\SupplyDates;
use App\Domains\Reminders\Enums\CountFrom;
use App\Domains\Reminders\Support\ReminderPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Adds a reminder, or changes the messages that are not sent yet. All problems are answered at once. */
class SaveReminderRequest extends FormRequest
{
    use ReminderInputRules;

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $medicines = $this->medicineRules();

        if (! $this->isNew()) {
            // Left out once a message was sent: then only the messages can change.
            $medicines['medicines'] = ['sometimes', ...$medicines['medicines']];
        }

        return [
            ...$this->isNew()
                ? [
                    'patient_id' => ['bail', 'required', 'string', 'uuid'],
                    'count_from' => ['required', Rule::in(array_column(CountFrom::available(), 'value'))],
                ]
                : ['version' => ['bail', 'required', 'integer', 'min:1']],
            'staff_call_days' => $this->staffCallRules(),
            ...$this->timeRules($this->isNew() ? 1 : 0),
            ...$medicines,
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->refuseRepeatedDays($validator);

            foreach ($this->unusedTimes($validator) as $index) {
                $field = "times.{$index}.days_before";

                if (! $validator->errors()->has($field)) {
                    $validator->errors()->add($field, 'Enter a number smaller than the days of supply');
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return $this->medicineNames();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['patient_id.*' => 'Select the patient.', ...$this->sharedMessages()];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** @return array<string, mixed> */
    public function fields(): array
    {
        $input = $this->validated();

        return [
            ...$this->isNew() ? ['patient_id' => $input['patient_id']] : [],
            'staff_call_days' => (int) $input['staff_call_days'],
            'times' => $this->cleanTimes($input['times']),
            ...isset($input['medicines']) ? ['medicines' => $this->cleanMedicines($input['medicines'])] : [],
        ];
    }

    private function isNew(): bool
    {
        return $this->isMethod('POST');
    }

    /** @return list<int> Worked out with the medicines that are filled in correctly. */
    private function unusedTimes(Validator $validator): array
    {
        $rows = [];
        $times = [];

        foreach ($this->typedList('medicines', $validator) as $index => $medicine) {
            if (is_array($medicine) && ! $validator->errors()->hasAny(["medicines.{$index}.start_date", "medicines.{$index}.days_of_supply", "medicines.{$index}"])) {
                $days = (int) $medicine['days_of_supply'];
                $rows[] = ['days_of_supply' => $days, 'due_date' => SupplyDates::endsOn($medicine['start_date'], $days)];
            }
        }

        foreach ($this->typedList('times', $validator) as $index => $time) {
            if (is_array($time) && ! $validator->errors()->hasAny(["times.{$index}.days_before", "times.{$index}"])) {
                $times[$index] = ['days_before' => (int) $time['days_before']];
            }
        }

        return ReminderPlan::unusedTimes($rows, $times);
    }
}
