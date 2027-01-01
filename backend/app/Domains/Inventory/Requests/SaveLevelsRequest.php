<?php

namespace App\Domains\Inventory\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Both levels are sent, because they depend on each other. Null empties one. */
class SaveLevelsRequest extends FormRequest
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
        $level = ['bail', 'present', 'nullable', 'integer', 'min:0', 'max:'.config('inventory.max_stock')];

        return ['minimum_stock' => $level, 'reorder_level' => $level];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            [$minimum, $reorderLevel] = [$this->input('minimum_stock'), $this->input('reorder_level')];

            if ($minimum !== null && $reorderLevel !== null && (int) $reorderLevel < (int) $minimum) {
                $validator->errors()->add('reorder_level', 'The reorder level cannot be below the minimum stock.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.max' => 'This number is too high.',
            'minimum_stock.*' => 'Enter a whole number, or leave it empty.',
            'reorder_level.*' => 'Enter a whole number, or leave it empty.',
        ];
    }

    public function level(string $field): ?int
    {
        $level = $this->validated($field);

        return $level === null ? null : (int) $level;
    }
}
