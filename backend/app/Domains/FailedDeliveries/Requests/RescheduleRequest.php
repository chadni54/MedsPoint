<?php

namespace App\Domains\FailedDeliveries\Requests;

use App\Domains\Deliveries\Services\DeliveryDates;
use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Domains\Patients\Requests\PatientFieldRules;
use App\Domains\Schedule\Support\TimeSlots;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RescheduleRequest extends FormRequest
{
    use PatientFieldRules;

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizedAddress($this->only(['address', 'postcode'])));

        if (is_string($this->input('note'))) {
            $this->merge(['note' => Str::squish($this->input('note')) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $time = ['bail', 'required', 'string', Rule::in(TimeSlots::times())];
        $address = $this->addressFields();
        $noNhsNumber = new NoNhsNumber('Remove the NHS number. Riders see this.');

        return [
            'version' => ['bail', 'required', 'integer', 'min:1'],
            // Also for a same-day delivery.
            'delivery_date' => [
                'bail', 'required', 'string', 'date_format:Y-m-d',
                'after_or_equal:'.DeliveryDates::first(), 'before_or_equal:'.DeliveryDates::last(),
            ],
            'slot_from' => $time,
            'slot_to' => [...$time, 'after:slot_from'],
            // The service checks that it is a rider who can get deliveries.
            'rider_id' => ['bail', 'required', 'string', 'uuid'],
            // For this delivery only. The record of the patient does not change.
            'address' => ['bail', 'required', ...$address['address'], $noNhsNumber],
            'postcode' => ['bail', 'required', ...$address['postcode']],
            'note' => ['bail', 'nullable', 'string', 'max:250', $noNhsNumber],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_date.after_or_equal' => 'Choose today or a later date.',
            'delivery_date.before_or_equal' => 'Choose a date within '.config('deliveries.dates.max_days_ahead').' days.',
            'delivery_date.*' => 'Choose the new date.',
            'slot_from.*' => 'Choose the start time.',
            'slot_to.after' => 'Choose an end time after the start time.',
            'slot_to.*' => 'Choose the end time.',
            'rider_id.*' => 'Choose one available rider.',
            ...$this->addressMessages(),
            'note.max' => 'Use 250 characters or fewer.',
        ];
    }

    /** @return array<string, mixed> */
    public function details(): array
    {
        return ['note' => null, ...Arr::except($this->validated(), ['version', 'rider_id'])];
    }
}
