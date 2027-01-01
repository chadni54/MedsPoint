<?php

namespace App\Domains\Schedule\Requests;

use App\Domains\Schedule\Support\TimeSlots;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AssignRequest extends FormRequest
{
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
        $time = ['bail', 'required', 'string', Rule::in(TimeSlots::times())];

        return [
            'deliveries' => ['bail', 'required', 'array', 'list', 'max:'.config('schedule.assign.max_deliveries')],
            'deliveries.*' => ['bail', 'array:id,version'],
            'deliveries.*.id' => ['bail', 'required', 'string', 'uuid', 'distinct:ignore_case'],
            'deliveries.*.version' => ['bail', 'required', 'integer', 'min:1'],
            'slot_from' => $time,
            'slot_to' => [...$time, 'after:slot_from'],
            // The service checks that it is a rider who can get deliveries.
            'rider_id' => ['bail', 'required', 'string', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'deliveries.max' => 'Choose :max deliveries or fewer.',
            'deliveries.*' => 'Choose at least one delivery.',
            'slot_from.*' => 'Choose the start time.',
            'slot_to.after' => 'Choose an end time after the start time.',
            'slot_to.*' => 'Choose the end time.',
            'rider_id.*' => 'Choose one available rider.',
        ];
    }

    /** @return array<string, int> Request ID => version. */
    public function versions(): array
    {
        return collect($this->validated('deliveries'))
            ->mapWithKeys(fn (array $delivery) => [Str::lower($delivery['id']) => (int) $delivery['version']])
            ->all();
    }
}
