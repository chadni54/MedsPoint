<?php

namespace App\Domains\Orders\Requests;

use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Orders\Enums\EntryWay;
use App\Domains\Orders\Enums\OrderSource;
use App\Domains\Orders\Exceptions\RxwebReferenceUsed;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderFormCheck;
use App\Domains\Orders\Services\OrderMedicines;
use App\Domains\Orders\Services\OrderService;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Shared\Support\UkDate;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Enters or edits an order. Both send every field, because the way the order came decides
 * which fields there are. All problems are answered at once (screen 63).
 */
class SaveOrderRequest extends FormRequest
{
    /** @var ?array<int|string, ?Medicine> */
    private ?array $typedMedicines = null;

    private ?Order $order = null;

    private ?Order $usedIn = null;

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('order') !== null) {
            $this->order = app(OrderService::class)->details($this->route('order'));
        }

        $this->merge(array_filter([
            'rxweb_order_ref' => is_string($this->input('rxweb_order_ref')) ? Str::upper(Str::squish($this->input('rxweb_order_ref'))) : null,
            'note' => is_string($this->input('note')) ? Str::squish($this->input('note')) : null,
        ], fn (?string $value) => $value !== null));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $way = $this->way();
        // Until the way is chosen, only that is asked.
        $only = fn (EntryWay $wanted, array $rules) => match (true) {
            $way === $wanted => $rules,
            $way === null => ['nullable'],
            default => ['prohibited'],
        };

        return [
            ...$this->order === null ? [] : ['version' => ['bail', 'required', 'integer', 'min:1']],
            'entry_way' => ['bail', 'required', 'string', Rule::enum(EntryWay::class)],
            'source' => match ($way) {
                null => ['nullable'],
                // There is only one, so the form does not ask for it.
                EntryWay::NewFromGp => ['nullable', Rule::in([OrderSource::NewFromGp->value])],
                default => ['bail', 'required', 'string', Rule::in(array_column($way->sources(), 'value'))],
            },
            'patient_id' => ['bail', 'required', 'string', 'uuid'],
            'rxweb_order_ref' => ['bail', 'required', 'string', 'max:30'],
            'gp_surgery_id' => $only(EntryWay::NewFromGp, ['bail', 'required', 'string', 'uuid']),
            'gp_id' => $only(EntryWay::NewFromGp, ['bail', 'nullable', 'string', 'uuid']),
            'gp_request_id' => $only(EntryWay::MedspointRepeat, ['bail', 'required', 'string', 'uuid']),
            'prescription_date' => [
                'bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.UkDate::today(),
            ],
            'prescription_type' => ['bail', 'required', 'string', Rule::in($this->allowedTypes())],
            'set_reminder' => ['required', 'boolean'],
            'note' => ['bail', 'nullable', 'string', 'max:500', new NoNhsNumber('Remove the NHS number from the note.')],
            'items' => ['bail', 'required', 'array', 'list', 'min:1', 'max:'.config('orders.items.max')],
            // The end date is worked out here, never sent.
            'items.*' => ['array:medicine_id,quantity,days_of_supply,start_date'],
            'items.*.medicine_id' => ['bail', 'required', 'string', 'uuid'],
            'items.*.quantity' => ['bail', 'required', 'integer', 'min:1', 'max:'.config('orders.items.max_quantity')],
            'items.*.days_of_supply' => ['bail', 'required', 'integer', 'min:1', 'max:'.config('orders.items.max_days_of_supply')],
            'items.*.start_date' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
        ];
    }

    /** @return list<callable> */
    public function after(OrderFormCheck $check): array
    {
        return [function (Validator $validator) use ($check): void {
            $isFine = fn (string ...$fields) => ! $validator->errors()->hasAny($fields);
            $way = $this->way();

            if ($isFine('rxweb_order_ref')) {
                $this->usedIn = $check->usedIn($this->input('rxweb_order_ref'), $this->order);
                if ($this->usedIn !== null) {
                    $validator->errors()->add('rxweb_order_ref', 'Already used.');
                }
            }

            $problems = [];

            if ($way === EntryWay::NewFromGp && $isFine('gp_surgery_id', 'gp_id')) {
                $problems += $check->gpProblems($this->input('gp_surgery_id'), $this->input('gp_id'), $this->order);
            }

            // Not for a list that is already refused, such as one with a million rows.
            if ($isFine('items', 'items.*.medicine_id')) {
                $isFromRequest = $way === EntryWay::MedspointRepeat && $isFine('gp_request_id', 'patient_id');
                $medicines = $this->typedMedicines();
                $problems += $check->medicineProblems(
                    $medicines,
                    $isFromRequest ? $this->input('gp_request_id') : null,
                    $isFromRequest ? $this->input('patient_id') : null,
                    $this->order,
                );
                $problems += $isFromRequest
                    ? $check->gpRequestProblems($this->input('gp_request_id'), $this->input('patient_id'), $medicines, $this->order)
                    : [];
            }

            // REM-02: only a Repeat order gets a reminder.
            if ($isFine('prescription_type', 'set_reminder') && $this->boolean('set_reminder') && $this->input('prescription_type') === PrescriptionType::OneOff->value) {
                $problems['prescription_type'] = 'Choose Repeat, or untick the next reminder.';
            }

            foreach ($problems as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        }];
    }

    /** @return array<string, string> "Amlodipine 5 mg: enter a quantity of 1 or more" */
    public function attributes(): array
    {
        $names = [];

        foreach ($this->typedMedicines() as $index => $medicine) {
            foreach (['quantity', 'days_of_supply', 'start_date'] as $field) {
                $names["items.{$index}.{$field}"] = $medicine?->label() ?? 'Medicine '.((int) $index + 1);
            }
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entry_way.*' => 'Choose how this order came.',
            'source.*' => $this->way() === EntryWay::MedspointRepeat ? 'Choose who ordered.' : 'Choose where the patient asked.',
            'patient_id.*' => 'Select the patient.',
            'rxweb_order_ref.max' => 'Use 30 characters or fewer.',
            'rxweb_order_ref.*' => 'Enter the RXWeb order ref.',
            'gp_surgery_id.*' => 'Select the GP.',
            'gp_id.*' => 'Select the GP.',
            'gp_request_id.prohibited' => 'This order needs no GP request.',
            'gp_request_id.*' => 'Select the approved GP request.',
            'prescription_date.*' => 'Enter a valid prescription date.',
            'prescription_type.*' => 'Select the prescription type.',
            'note.max' => 'Use 500 characters or fewer.',
            'items.max' => 'Add '.config('orders.items.max').' medicines or fewer.',
            'items.required' => 'Add at least one medicine.',
            'items.min' => 'Add at least one medicine.',
            'items.*.medicine_id.*' => 'Select a medicine.',
            'items.*.quantity.max' => ':attribute: this quantity is too high',
            'items.*.quantity.*' => ':attribute: enter a quantity of 1 or more',
            'items.*.days_of_supply.max' => ':attribute: use '.config('orders.items.max_days_of_supply').' days or fewer',
            'items.*.days_of_supply.*' => ':attribute: enter the days of supply',
            'items.*.start_date.*' => ':attribute: enter a valid start date',
        ];
    }

    protected function failedValidation(ValidatorContract $validator): never
    {
        if ($this->usedIn !== null) {
            throw new RxwebReferenceUsed($this->usedIn, $validator->errors()->toArray());
        }

        parent::failedValidation($validator);
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** @return array<string, mixed> Every field, also the ones that this way does not have. */
    public function fields(): array
    {
        $isErd = $this->validated('prescription_type') === PrescriptionType::Erd->value;

        return [
            'gp_surgery_id' => null,
            'gp_id' => null,
            'gp_request_id' => null,
            'note' => null,
            ...Arr::except($this->validated(), 'version'),
            'source' => $this->validated('source') ?? OrderSource::NewFromGp->value,
            // OR-24: whatever the form says.
            'set_reminder' => ! $isErd && $this->boolean('set_reminder'),
        ];
    }

    private function way(): ?EntryWay
    {
        return is_string($this->input('entry_way')) ? EntryWay::tryFrom($this->input('entry_way')) : null;
    }

    /** @return list<string> */
    private function allowedTypes(): array
    {
        $source = is_string($this->input('source')) ? OrderSource::tryFrom($this->input('source')) : null;

        return array_column(array_filter(
            PrescriptionType::cases(),
            fn (PrescriptionType $type) => EntryWay::acceptsType($source, $type),
        ), 'value');
    }

    /** @return array<int|string, ?Medicine> */
    private function typedMedicines(): array
    {
        return $this->typedMedicines ??= app(OrderMedicines::class)->typed(
            is_array($this->input('items')) ? $this->input('items') : [],
        );
    }
}
