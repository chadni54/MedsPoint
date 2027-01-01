<?php

namespace App\Domains\FailedDeliveries\Requests;

use App\Domains\FailedDeliveries\Enums\FailureReason;
use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RecordFailureRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('comment'))) {
            $this->merge(['comment' => Str::squish($this->input('comment')) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delivery_id' => ['bail', 'required', 'string', 'uuid'],
            // It comes with the chosen delivery, so it is not a field of its own on the form.
            'version' => ['bail', 'required_with:delivery_id', 'integer', 'min:1'],
            'reason' => ['bail', 'required', 'string', Rule::enum(FailureReason::class)],
            'attempt_date' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after:1999-12-31', 'before_or_equal:'.UkDate::today()],
            'attempt_time' => ['bail', 'required', 'string', 'date_format:H:i'],
            'comment' => [
                'bail', Rule::requiredIf($this->input('reason') === FailureReason::Other->value),
                'nullable', 'string', 'max:250', new NoNhsNumber('Remove the NHS number.'),
            ],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->hasAny(['attempt_date', 'attempt_time']) && $this->attemptedAt()->isFuture()) {
                $validator->errors()->add('attempt_time', 'Choose a time that has passed.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_id.*' => 'Choose a delivery request.',
            'reason.*' => 'Choose a reason.',
            'attempt_date.before_or_equal' => 'Choose today or an earlier date.',
            'attempt_date.*' => 'Choose the date.',
            'attempt_time.*' => 'Choose the time.',
            'comment.required' => 'Write what happened.',
            'comment.max' => 'Use 250 characters or fewer.',
            'comment.string' => 'Write what happened.',
        ];
    }

    public function reason(): FailureReason
    {
        return $this->enum('reason', FailureReason::class);
    }

    public function attemptedAt(): CarbonImmutable
    {
        return UkDate::at($this->input('attempt_date'), $this->input('attempt_time'));
    }
}
