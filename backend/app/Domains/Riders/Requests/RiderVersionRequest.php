<?php

namespace App\Domains\Riders\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RiderVersionRequest extends FormRequest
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

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
