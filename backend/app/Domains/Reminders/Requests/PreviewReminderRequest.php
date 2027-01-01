<?php

namespace App\Domains\Reminders\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Dates for Add reminder, the order form and the example on the settings page. */
class PreviewReminderRequest extends FormRequest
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
        $times = $this->timeRules(needsTime: false);
        $times['times'] = ['sometimes', ...$times['times']];

        return [
            'patient_id' => ['bail', 'nullable', 'string', 'uuid'],
            ...$times,
            ...$this->medicineRules(needsId: false),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [$this->refuseRepeatedDays(...)];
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

    /** @return array<string, mixed> */
    public function fields(): array
    {
        $input = $this->validated();

        return [
            'patient_id' => $input['patient_id'] ?? null,
            ...isset($input['times']) ? ['times' => $this->cleanTimes($input['times'])] : [],
            'medicines' => $this->cleanMedicines($input['medicines']),
        ];
    }
}
