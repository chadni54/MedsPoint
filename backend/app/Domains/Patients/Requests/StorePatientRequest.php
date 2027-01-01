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
        $this->merge($this->normalize($this->all()));
    }

    /**
     * Import uses it too, so that a file is read like the form.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed> Only the fields that have a stored format.
     */
    public function normalize(#[\SensitiveParameter] array $input): array
    {
        $address = $input['address'] ?? null;

        return [
            ...$this->normalized($input),
            ...is_array($address) ? ['address' => $this->normalizedAddress($address)] : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $optional = ['email', 'gp_id', 'next_gp_review', 'rxweb_reference', 'delivery_note'];
        $withDefault = ['reminders_allowed'];
        $rules = ['address' => ['array:address,postcode']];

        foreach ($this->patientFields() as $field => $fieldRules) {
            $rules[$field] = match (true) {
                in_array($field, $optional, true) => ['bail', ...$fieldRules],
                in_array($field, $withDefault, true) => ['bail', 'sometimes', 'required', ...$fieldRules],
                default => ['bail', 'required', ...$fieldRules],
            };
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
