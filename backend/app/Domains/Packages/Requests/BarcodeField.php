<?php

namespace App\Domains\Packages\Requests;

use Illuminate\Support\Str;

/** The barcode number, as it is scanned or typed. */
trait BarcodeField
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('barcode'))) {
            $this->merge(['barcode' => Str::upper(trim($this->input('barcode')))]);
        }
    }

    /** @return list<string> */
    protected function barcodeRules(): array
    {
        return ['bail', 'required', 'string', 'regex:/\A[A-Z0-9\-]{4,50}\z/'];
    }

    /** @return array<string, string> */
    protected function barcodeMessages(): array
    {
        return [
            'barcode.regex' => 'Check the barcode number. Use 4 to 50 letters, digits or hyphens.',
            'barcode.*' => 'Scan or type the barcode number.',
        ];
    }
}
