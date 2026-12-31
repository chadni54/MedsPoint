<?php

namespace App\Domains\GpRequests\Requests;

use App\Domains\GpRequests\Rules\NoNhsNumber;

class MarkSentRequest extends VersionRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'sent_on' => ['bail', 'required', 'string', 'date_format:Y-m-d'],
            'portal_reference' => ['bail', 'nullable', 'string', 'max:60', new NoNhsNumber],
            'note' => ['bail', 'nullable', 'string', 'max:500', new NoNhsNumber],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sent_on.*' => 'Enter a valid date.',
            'portal_reference.max' => 'Use 60 characters or fewer.',
            'note.max' => 'Use 500 characters or fewer.',
        ];
    }
}
