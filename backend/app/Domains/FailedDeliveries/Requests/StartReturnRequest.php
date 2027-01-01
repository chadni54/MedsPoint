<?php

namespace App\Domains\FailedDeliveries\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartReturnRequest extends FormRequest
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
        return ['version' => ['bail', 'required', 'integer', 'min:1']];
    }
}
