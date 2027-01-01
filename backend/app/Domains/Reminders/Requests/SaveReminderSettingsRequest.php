<?php

namespace App\Domains\Reminders\Requests;

use App\Domains\Reminders\Enums\CountFrom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveReminderSettingsRequest extends FormRequest
{
    use ReminderInputRules;

    private const WAYS = ['show_website', 'show_bewell', 'show_gp', 'show_staff'];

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
        return [
            'count_from' => ['required', Rule::in(array_column(CountFrom::available(), 'value'))],
            'staff_call_days' => $this->staffCallRules(),
            ...$this->timeRules(),
            ...array_fill_keys(self::WAYS, ['required', 'boolean']),
            'confirm_current_supplies' => ['boolean'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [$this->refuseRepeatedDays(...), function (Validator $validator): void {
            if (! $validator->errors()->hasAny(self::WAYS) && ! Arr::first(self::WAYS, fn (string $way) => $this->boolean($way))) {
                $validator->errors()->add('show_website', 'Choose at least one way to order.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->sharedMessages();
    }

    /** @return array<string, mixed> */
    public function fields(): array
    {
        $input = $this->validated();

        return [
            'count_from' => $input['count_from'],
            'staff_call_days' => (int) $input['staff_call_days'],
            'times' => $this->cleanTimes($input['times']),
            ...Arr::mapWithKeys(self::WAYS, fn (string $way) => [$way => $this->boolean($way)]),
        ];
    }
}
