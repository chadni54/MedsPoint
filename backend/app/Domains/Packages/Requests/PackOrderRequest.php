<?php

namespace App\Domains\Packages\Requests;

use App\Domains\Packages\Services\PackageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** PAC-15: a missing medicine and a wrong barcode are answered at once. */
class PackOrderRequest extends FormRequest
{
    use BarcodeField;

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
        return [
            'order_id' => ['bail', 'required', 'string', 'uuid'],
            'item_ids' => ['bail', 'present', 'array', 'list', 'max:'.config('orders.items.max')],
            'item_ids.*' => ['bail', 'required', 'string', 'uuid'],
            'barcode' => $this->barcodeRules(),
        ];
    }

    /** @return list<callable> */
    public function after(PackageService $packages): array
    {
        return [function (Validator $validator) use ($packages): void {
            $errors = $validator->errors();

            if ($errors->has('order_id')) {
                return;
            }

            $problems = $packages->problems(
                $this->input('order_id'),
                $errors->hasAny(['item_ids', 'item_ids.*']) ? null : $this->input('item_ids'),
                $errors->has('barcode') ? null : $this->input('barcode'),
            );

            foreach ($problems as $field => $message) {
                $errors->add($field, $message);
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order_id.*' => 'Select an order.',
            'item_ids.*' => 'Put every medicine in the package, or go back to the order.',
            ...$this->barcodeMessages(),
        ];
    }
}
