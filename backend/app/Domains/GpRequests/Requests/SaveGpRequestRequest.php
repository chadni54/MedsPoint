<?php

namespace App\Domains\GpRequests\Requests;

use App\Domains\GpRequests\Enums\RequestSource;
use App\Domains\GpRequests\Enums\SendMethod;
use App\Domains\GpRequests\Rules\NhsNetAddress;
use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Domains\GpRequests\Services\RequestMedicines;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creates or edits a request. When editing, only the fields that are sent are changed.
 *
 * Save as Pending may leave some fields empty. With "for_sending", every field that Send to GP
 * needs is checked as well, before anything is saved.
 */
class SaveGpRequestRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'gp_email' => is_string($this->input('gp_email')) ? Str::lower($this->input('gp_email')) : null,
            'message_to_gp' => is_string($this->input('message_to_gp')) ? Str::squish($this->input('message_to_gp')) : null,
        ], fn (?string $value) => $value !== null));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isNew = $this->isMethod('POST');
        $isForSending = $this->boolean('for_sending');
        $always = $isNew || $isForSending ? ['required'] : ['sometimes', 'required'];
        $toSend = $isForSending ? ['required'] : ['sometimes', 'nullable'];
        $needsEmail = $isForSending && $this->input('send_method') === SendMethod::Nhsmail->value;

        return [
            ...$isNew
                ? [
                    'patient_id' => ['bail', 'required', 'string', 'uuid'],
                    'reminder_id' => ['bail', 'nullable', 'string', 'uuid'],
                ]
                : ['version' => ['bail', 'required', 'integer', 'min:1']],
            'for_sending' => ['boolean'],
            'allow_repeats' => ['boolean'],
            'source' => ['bail', ...$toSend, 'string', Rule::enum(RequestSource::class)],
            'send_method' => ['bail', ...$toSend, 'string', Rule::enum(SendMethod::class)],
            'gp_surgery_id' => ['bail', ...$always, 'string', 'uuid'],
            'gp_id' => ['bail', 'sometimes', 'nullable', 'string', 'uuid'],
            'gp_email' => ['bail', ...$needsEmail ? ['required'] : ['sometimes', 'nullable'], 'string', 'email:rfc,filter', 'max:254', new NhsNetAddress],
            'message_to_gp' => ['bail', 'sometimes', 'nullable', 'string', 'max:500', new NoNhsNumber],
            'items' => ['bail', ...$always, 'array', 'list', 'min:1', 'max:'.config('gp_requests.items.max')],
            'items.*' => ['array:medicine_id,quantity'],
            'items.*.medicine_id' => ['bail', 'required', 'string', 'uuid'],
            'items.*.quantity' => ['bail', 'required', 'integer', 'min:1', 'max:'.config('gp_requests.items.max_quantity')],
        ];
    }

    /** @return list<callable> */
    public function after(RequestMedicines $medicines): array
    {
        return [function (Validator $validator) use ($medicines): void {
            // Not for a list that is already refused, such as one with a million rows.
            if ($validator->errors()->hasAny(['items', 'items.*.medicine_id']) || ! is_array($this->input('items'))) {
                return;
            }

            foreach ($medicines->problems($this->input('items')) as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reminder_id.*' => 'Open the reminder again, and create the request from there.',
            'source.*' => 'Choose where the order came from.',
            'send_method.*' => 'Choose how to send the request.',
            'gp_surgery_id.*' => 'Select the GP surgery.',
            'gp_id.*' => 'Select a GP of this surgery.',
            'gp_email.required' => 'Enter a valid email address.',
            'gp_email.string' => 'Enter a valid email address.',
            'gp_email.email' => 'Enter a valid email address.',
            'gp_email.max' => 'Enter a valid email address.',
            'message_to_gp.max' => 'Use 500 characters or fewer.',
            'items.max' => 'Add '.config('gp_requests.items.max').' medicines or fewer.',
            'items.required' => 'Add at least one medicine.',
            'items.min' => 'Add at least one medicine.',
            'items.*.medicine_id.*' => 'Select a medicine.',
            'items.*.quantity.max' => 'This quantity is too high.',
            'items.*.quantity.*' => 'Enter a quantity for each medicine.',
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    public function allowsRepeats(): bool
    {
        return $this->boolean('allow_repeats');
    }

    /** @return array<string, mixed> The fields of the request itself. */
    public function fields(): array
    {
        return Arr::except($this->validated(), ['version', 'for_sending', 'allow_repeats']);
    }
}
