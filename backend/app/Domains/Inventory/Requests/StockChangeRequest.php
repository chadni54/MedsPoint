<?php

namespace App\Domains\Inventory\Requests;

use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Domains\Inventory\Enums\MovementReason;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** What the forms that change stock have in common. */
abstract class StockChangeRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('batch_number'))) {
            $this->merge(['batch_number' => Str::upper(Str::squish($this->input('batch_number')))]);
        }
    }

    /** @return list<mixed> */
    protected function quantityRules(int $min): array
    {
        return ['bail', 'required', 'integer', "min:{$min}", 'max:'.config('inventory.max_stock')];
    }

    /** @return list<mixed> The UK day on which it happened, for what is typed in later. */
    protected function dateRules(): array
    {
        $first = CarbonImmutable::parse(UkDate::today())->subDays(config('inventory.change_days_back'))->toDateString();

        return ['bail', 'required', 'string', 'date_format:Y-m-d', 'before_or_equal:'.UkDate::today(), "after_or_equal:{$first}"];
    }

    /** @return list<mixed> */
    protected function requestIdRules(): array
    {
        return ['bail', 'required', 'string', 'uuid'];
    }

    /**
     * @param  list<MovementReason>  $reasons
     * @return array<string, mixed>
     */
    protected function reasonRules(array $reasons): array
    {
        return [
            'reason' => ['bail', 'required', 'string', Rule::in(array_column($reasons, 'value'))],
            'note' => ['bail', 'nullable', 'required_if:reason,'.MovementReason::Other->value, 'string', 'max:500', new NoNhsNumber('Remove the NHS number.')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.max' => 'This number is too high.',
            'quantity.*' => 'Enter 1 or more.',
            'happened_on.before_or_equal' => 'Select today or an earlier date.',
            'happened_on.after_or_equal' => 'Select a date in the last '.config('inventory.change_days_back').' days.',
            'happened_on.*' => 'Enter a valid date.',
            'batch_id.*' => 'Select a batch.',
            'batch_number.max' => 'Use 50 characters or fewer.',
            'batch_number.*' => 'Enter the batch number on the pack.',
            'reason.*' => 'Select a reason.',
            'note.required_if' => 'Write what happened.',
            'note.max' => 'Use 500 characters or fewer.',
            'reference.max' => 'Use 60 characters or fewer.',
        ];
    }
}
