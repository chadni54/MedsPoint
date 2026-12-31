<?php

namespace App\Domains\GpRequests\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** For actions that need only the version the person saw (GP-46). */
class VersionRequest extends FormRequest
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
