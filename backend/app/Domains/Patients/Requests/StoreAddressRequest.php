<?php

namespace App\Domains\Patients\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    use PatientFieldRules;

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizedAddress($this->only(['address', 'postcode', 'label'])));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $fields = $this->addressFields();

        return [
            'address' => ['bail', ...$this->presence(), ...$fields['address']],
            'postcode' => ['bail', ...$this->presence(), ...$fields['postcode']],
            'label' => ['bail', 'nullable', 'string', 'max:40'],
            'is_primary' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...$this->addressMessages(), 'label.max' => 'Use 40 characters or fewer.'];
    }

    /** @return list<string> */
    protected function presence(): array
    {
        return ['required'];
    }
}
