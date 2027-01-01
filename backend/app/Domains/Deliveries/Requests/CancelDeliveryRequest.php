<?php

namespace App\Domains\Deliveries\Requests;

use App\Domains\GpRequests\Rules\NoNhsNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class CancelDeliveryRequest extends FormRequest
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
            'reason' => ['bail', 'required', 'string', 'max:250', new NoNhsNumber('Remove the NHS number.')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.max' => 'Use 250 characters or fewer.',
            'reason.*' => 'Enter a reason.',
        ];
    }
}
