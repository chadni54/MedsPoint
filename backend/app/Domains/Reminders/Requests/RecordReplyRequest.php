<?php

namespace App\Domains\Reminders\Requests;

use App\Domains\GpRequests\Requests\VersionRequest;
use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Domains\Reminders\Enums\PatientAnswer;
use App\Domains\Reminders\Enums\ReplyChannel;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RecordReplyRequest extends VersionRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('note'))) {
            $this->merge(['note' => Str::squish($this->input('note'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'answer' => ['bail', 'required', 'string', Rule::enum(PatientAnswer::class)],
            'reply_channel' => ['bail', 'required', 'string', Rule::enum(ReplyChannel::class)],
            'note' => ['bail', 'nullable', 'string', 'max:500', new NoNhsNumber('Remove the NHS number from the note.')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answer.*' => 'Choose what the patient said.',
            'reply_channel.*' => 'Choose how the reply came.',
            'note.max' => 'Use 500 characters or fewer.',
        ];
    }
}
