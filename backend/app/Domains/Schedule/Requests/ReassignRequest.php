<?php

namespace App\Domains\Schedule\Requests;

use App\Domains\GpRequests\Rules\NoNhsNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ReassignRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => Str::squish($this->input('reason'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['bail', 'required', 'integer', 'min:1'],
            'rider_id' => ['bail', 'required', 'string', 'uuid'],
            'reason' => ['bail', 'required', 'string', 'max:250', new NoNhsNumber('Remove the NHS number.')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rider_id.*' => 'Choose the new rider.',
            'reason.max' => 'Use 250 characters or fewer.',
            // Not "reason.*": that would also replace the message about the NHS number.
            'reason.required' => 'Enter the reason.',
            'reason.string' => 'Enter the reason.',
        ];
    }
}
