<?php

namespace App\Domains\GpRequests\Requests;

use App\Domains\GpRequests\Enums\ItemDecision;
use App\Domains\GpRequests\Enums\ReplyChannel;
use App\Domains\GpRequests\Rules\NoNhsNumber;
use Illuminate\Validation\Rule;

class SaveDecisionRequest extends VersionRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'reply_date' => ['bail', 'required', 'string', 'date_format:Y-m-d'],
            'reply_channel' => ['bail', 'required', 'string', Rule::enum(ReplyChannel::class)],
            'note' => ['bail', 'nullable', 'string', 'max:500', new NoNhsNumber],
            'items' => ['bail', 'required', 'array', 'list', 'max:'.config('gp_requests.items.max')],
            'items.*' => ['array:id,decision,reason'],
            'items.*.id' => ['bail', 'required', 'string', 'uuid'],
            'items.*.decision' => ['bail', 'required', 'string', Rule::enum(ItemDecision::class)->except(ItemDecision::Waiting)],
            'items.*.reason' => [
                'bail', 'required_if:items.*.decision,'.ItemDecision::Rejected->value, 'nullable', 'string', 'max:200', new NoNhsNumber,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reply_date.*' => 'Enter a valid date.',
            'reply_channel.*' => 'Choose how the reply was received.',
            'note.max' => 'Use 500 characters or fewer.',
            'items.*.reason.required_if' => 'Enter the reason.',
            'items.*.reason.max' => 'Use 200 characters or fewer.',
            'items.*.decision.*' => 'Choose Approved or Rejected for each medicine.',
            'items.required' => 'Choose Approved or Rejected for each medicine.',
        ];
    }
}
