<?php

namespace App\Domains\Medicines\Requests;

use App\Domains\Medicines\Enums\DosageForm;
use App\Domains\Medicines\Enums\MedicineUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Adds or edits a medicine. When editing, only the fields that are sent are changed. */
class SaveMedicineRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'product_name', 'strength', 'rxweb_product_ref'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Str::squish($this->input($field))]);
            }
        }

        if (is_string($this->input('rxweb_product_ref'))) {
            // The unique index allows many nulls, but only one empty text.
            $this->merge(['rxweb_product_ref' => Str::upper($this->input('rxweb_product_ref')) ?: null]);
        }

        if (is_string($this->input('dmd_code'))) {
            $this->merge(['dmd_code' => preg_replace('/\s+/u', '', $this->input('dmd_code')) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        return [
            'name' => ['bail', ...$presence, 'string', 'max:150'],
            // The name on the pack.
            'product_name' => ['bail', ...$presence, 'string', 'max:150'],
            'rxweb_product_ref' => ['bail', 'sometimes', 'nullable', 'string', 'max:50'],
            // Text in the answer too: JavaScript cannot hold 18 digits.
            'dmd_code' => ['bail', 'sometimes', 'nullable', 'string', 'regex:/^[0-9]{6,18}$/D'],
            'strength' => ['bail', ...$presence, 'string', 'max:50'],
            'dosage_form' => ['bail', ...$presence, 'string', Rule::enum(DosageForm::class)],
            'unit' => ['bail', ...$presence, 'string', Rule::enum(MedicineUnit::class)],
            // How many of the unit are in one pack. Inventory counts boxes with it.
            'pack_size' => ['bail', ...$presence, 'integer', 'min:1', 'max:10000'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => 'Use 150 characters or fewer.',
            'name.*' => 'Enter the medicine name.',
            'product_name.max' => 'Use 150 characters or fewer.',
            'rxweb_product_ref.max' => 'Use 50 characters or fewer.',
            'product_name.*' => 'Enter the product name.',
            'dmd_code.*' => 'Enter the dm+d code with digits only, 6 to 18 of them.',
            'strength.max' => 'Use 50 characters or fewer.',
            'strength.*' => 'Enter the strength.',
            'dosage_form.*' => 'Select the dosage form.',
            'pack_size.*' => 'Enter a whole number from 1 to 10000.',
            'unit.*' => 'Select the unit.',
        ];
    }
}
