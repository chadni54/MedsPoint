<?php

namespace App\Domains\Returns\Requests;

use App\Domains\GpRequests\Rules\NoNhsNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ConfirmReturnRequest extends FormRequest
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
            'is_checked' => ['accepted'],
            'comment' => ['bail', 'nullable', 'string', 'max:250', new NoNhsNumber('Remove the NHS number.')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_checked.*' => 'Tick the box to confirm.',
            'comment.max' => 'Use 250 characters or fewer.',
        ];
    }
}
