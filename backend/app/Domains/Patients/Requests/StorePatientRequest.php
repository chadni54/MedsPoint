<?php

namespace App\Domains\Patients\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientRequest extends FormRequest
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
            ...$this->normalized(),
            ...is_array($address) ? ['address' => $this->normalizedAddress($address)] : [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $optional = ['email', 'gp_id', 'next_gp_review', 'rxweb_reference', 'delivery_note'];
        $rules = ['address' => ['array:address,postcode']];

        foreach ($this->patientFields() as $field => $fieldRules) {
            $rules[$field] = ['bail', ...in_array($field, $optional, true) ? [] : ['required'], ...$fieldRules];
        }

        foreach ($this->addressFields() as $field => $fieldRules) {
            $rules["address.{$field}"] = ['bail', 'required', ...$fieldRules];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->patientMessages(),
            ...$this->addressMessages('address.'),
            'address.array' => 'Enter the delivery address.',
        ];
    }
}
