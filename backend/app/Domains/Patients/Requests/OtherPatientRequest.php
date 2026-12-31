<?php

namespace App\Domains\Patients\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Names the second record of a pair. The first one is in the path. */
class OtherPatientRequest extends FormRequest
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
        return ['other_patient_id' => ['bail', 'required', 'string', 'uuid', function ($attribute, $value, $fail): void {
            if (strcasecmp($value, $this->route('patient')) === 0) {
                $fail('Choose another record. A record cannot be linked to itself.');
            }
        }]];
    }
}
