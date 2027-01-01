<?php

namespace App\Domains\Packages\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeBarcodeRequest extends FormRequest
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
        return ['barcode' => $this->barcodeRules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->barcodeMessages();
    }
}
