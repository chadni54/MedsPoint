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

        foreach (['product_name', 'strength'] as $field) {
            if ($this->has($field) && $this->input($field) === null) {
                $this->merge([$field => '']);
            }
        }

        if (is_string($this->input('rxweb_product_ref'))) {
            // The unique index allows many nulls, but only one empty text.
            $this->merge(['rxweb_product_ref' => Str::upper($this->input('rxweb_product_ref')) ?: null]);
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
            'product_name' => ['bail', 'sometimes', 'string', 'max:150'],
            'rxweb_product_ref' => ['bail', 'sometimes', 'nullable', 'string', 'max:50'],
            'strength' => ['bail', 'sometimes', 'string', 'max:50'],
            'dosage_form' => ['bail', ...$presence, 'string', Rule::enum(DosageForm::class)],
            'unit' => ['bail', ...$presence, 'string', Rule::enum(MedicineUnit::class)],
            // How many of the unit are in one pack. Null when it is not known.
            'pack_size' => ['bail', 'sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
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
            'strength.max' => 'Use 50 characters or fewer.',
            'dosage_form.*' => 'Select the dosage form.',
            'pack_size.*' => 'Enter a whole number from 1 to 10000, or leave it empty.',
            'unit.*' => 'Select the unit.',
        ];
    }
}
