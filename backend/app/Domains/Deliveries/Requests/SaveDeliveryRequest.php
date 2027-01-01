<?php

namespace App\Domains\Deliveries\Requests;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Services\DeliveryDates;
use App\Domains\Deliveries\Services\DeliveryService;
use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Domains\Patients\Requests\PatientFieldRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Creates or edits a delivery request. All problems are answered at once. */
class SaveDeliveryRequest extends FormRequest
{
    use PatientFieldRules;

    private const TEXTS = ['neighbour_name', 'neighbour_door', 'note'];

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizedAddress($this->only(['address', 'postcode'])));

        foreach (self::TEXTS as $field) {
            if (is_string($this->input($field))) {
                // Null and not an empty text: the database wants both neighbour fields or none.
                $this->merge([$field => Str::squish($this->input($field)) ?: null]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isSameDay = $this->input('delivery_type') === DeliveryType::SameDay->value;
        $address = $this->addressFields();
        $noNhsNumber = new NoNhsNumber('Remove the NHS number. Riders see this.');

        return [
            ...$this->isNew() ? [
                'patient_id' => ['bail', 'required', 'string', 'uuid'],
                'order_id' => ['bail', 'required', 'string', 'uuid'],
            ] : [
                'version' => ['bail', 'required', 'integer', 'min:1'],
            ],
            // For this delivery only. The record of the patient does not change.
            'address' => ['bail', 'required', ...$address['address'], $noNhsNumber],
            'postcode' => ['bail', 'required', ...$address['postcode']],
            'delivery_type' => ['bail', 'required', 'string', Rule::enum(DeliveryType::class)],
            // For a same-day delivery the server sets it.
            'delivery_date' => $isSameDay ? ['nullable'] : [
                'bail', 'required', 'string', 'date_format:Y-m-d',
                'after_or_equal:'.DeliveryDates::first(), 'before_or_equal:'.DeliveryDates::last(),
            ],
            'neighbour_name' => ['bail', 'required_with:neighbour_door', 'nullable', 'string', 'max:120', $noNhsNumber],
            'neighbour_door' => ['bail', 'required_with:neighbour_name', 'nullable', 'string', 'max:20', $noNhsNumber],
            'note' => ['bail', 'nullable', 'string', 'max:250', $noNhsNumber],
        ];
    }

    /** @return list<callable> */
    public function after(DeliveryService $deliveries): array
    {
        return [function (Validator $validator) use ($deliveries): void {
            if (! $this->isNew() || $validator->errors()->has('patient_id')) {
                return;
            }

            $orderId = $validator->errors()->has('order_id') ? null : $this->input('order_id');

            foreach ($deliveries->problems($this->input('patient_id'), $orderId) as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.*' => 'Select a patient.',
            'order_id.*' => 'Select an order.',
            'address.max' => 'Use 250 characters or fewer.',
            'address.required' => 'Add the delivery address.',
            'address.string' => 'Add the delivery address.',
            'postcode.required' => 'Add the postcode.',
            'postcode.*' => 'Enter a valid UK postcode.',
            'delivery_type.*' => 'Select the delivery type.',
            'delivery_date.after_or_equal' => 'Enter today or a later date.',
            'delivery_date.before_or_equal' => 'Enter a date within '.config('deliveries.dates.max_days_ahead').' days.',
            'delivery_date.*' => 'Enter a delivery date.',
            'neighbour_name.max' => 'Use 120 characters or fewer.',
            'neighbour_name.required_with' => "Enter the neighbour's name.",
            'neighbour_door.max' => 'Use 20 characters or fewer.',
            'neighbour_door.required_with' => 'Enter the door number.',
            'note.max' => 'Use 250 characters or fewer.',
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** @return array<string, mixed> Every field, also the ones that were not sent. */
    public function fields(): array
    {
        return [
            'delivery_date' => null,
            ...array_fill_keys(self::TEXTS, null),
            ...Arr::except($this->validated(), 'version'),
        ];
    }

    private function isNew(): bool
    {
        return $this->route('delivery') === null;
    }
}
