<?php

namespace App\Domains\GpRequests\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CopyGpRequestRequest extends FormRequest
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
        return ['allow_repeats' => ['boolean']];
    }
}
