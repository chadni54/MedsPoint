<?php

namespace App\Domains\Riders\Requests;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Patients\Support\UkMobile;
use App\Domains\Riders\Enums\RiderType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Adds or edits a rider. */
class SaveRiderRequest extends FormRequest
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

        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => UkMobile::normalize($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->route('rider') === null ? [] : ['version' => ['bail', 'required', 'integer', 'min:1']],
            'full_name' => ['bail', 'required', 'string', 'max:120'],
            'phone' => ['bail', 'required', 'string', 'regex:'.UkMobile::PATTERN],
            'rider_type' => ['bail', 'required', 'string', Rule::enum(RiderType::class)],
            // Riders are never invited: they start with a PIN.
            'status' => ['bail', 'required', 'string', Rule::in([UserStatus::Active->value, UserStatus::Inactive->value])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.max' => 'Use 120 characters or fewer.',
            'full_name.*' => 'Enter the rider name.',
            'phone.*' => 'Enter a full UK mobile number.',
            'rider_type.*' => 'Choose the rider type.',
            'status.*' => 'Choose the status.',
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** @return array{full_name: string, phone: string, rider_type: string, status: string} */
    public function fields(): array
    {
        return Arr::except($this->validated(), 'version');
    }
}
