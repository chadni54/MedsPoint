<?php

namespace App\Domains\Patients\Requests;

use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Foundation\Http\FormRequest;

/** Only the fields that are sent are changed. */
class UpdatePatientRequest extends FormRequest
{
    use PatientFieldRules;

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $address = $this->input('address');

        $this->merge([
            ...$this->normalized($this->all()),
            ...is_array($address) ? ['address' => $this->normalizedAddress($address)] : [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'version' => ['bail', 'required', 'integer', 'min:1'],
            'address' => ['bail', 'sometimes', 'required', 'array:address,postcode'],
        ];

        foreach ($this->patientFields() as $field => $fieldRules) {
            $rules[$field] = ['bail', 'sometimes', ...in_array('nullable', $fieldRules, true) ? [] : ['required'], ...$fieldRules];
        }

        foreach ($this->addressFields() as $field => $fieldRules) {
            $rules["address.{$field}"] = ['bail', 'required_with:address', ...$fieldRules];
        }

        // People who see only the last 4 digits cannot change the number. Checking it here,
        // before anything else, also keeps them from testing whose number it is.
        if (! NhsNumber::isVisibleTo($this)) {
            $rules['nhs_number'] = ['missing'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // Before 'nhs_number.*': the first match is used.
            'nhs_number.missing' => 'You cannot change the NHS number.',
            ...$this->patientMessages(),
            ...$this->addressMessages('address.'),
            'address.required' => 'Enter the delivery address.',
            'address.array' => 'Enter the delivery address.',
            'address.address.required_with' => 'Enter the delivery address.',
        ];
    }
}
