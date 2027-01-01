<?php

namespace App\Domains\Users\Requests;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Users\Enums\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Adds or edits a staff user. */
class SaveStaffRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('full_name'))) {
            $this->merge(['full_name' => Str::squish($this->input('full_name'))]);
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => User::normalizeEmail($this->input('email'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['bail', 'required', 'string', 'max:120'],
            'email' => ['bail', 'required', 'string', 'max:254', 'email:filter'],
            'role' => ['bail', 'required', 'string', Rule::enum(StaffRole::class)],
            // A new user is always invited, so the status is read only for an edit.
            ...$this->route('user') === null ? [] : [
                'version' => ['bail', 'required', 'integer', 'min:1'],
                'status' => ['bail', 'nullable', 'string', Rule::in([UserStatus::Active->value, UserStatus::Inactive->value])],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.max' => 'Use 120 characters or fewer.',
            'full_name.*' => 'Enter the name.',
            'email.*' => 'Enter a full email address.',
            'role.*' => 'Choose a role.',
            'status.*' => 'Choose a status.',
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** @return array{full_name: string, email: string, role: string, status?: ?string} */
    public function fields(): array
    {
        return Arr::except($this->validated(), 'version');
    }
}
