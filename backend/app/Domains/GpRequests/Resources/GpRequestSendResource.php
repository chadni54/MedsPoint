<?php

namespace App\Domains\GpRequests\Resources;

use App\Domains\GpRequests\Models\GpRequestSend;
use App\Domains\GpRequests\Support\NhsNumbersInText;
use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GpRequestSend */
class GpRequestSendResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'method' => $this->method->value,
            'to_email' => $this->to_email,
            'message_text' => $this->message_text === null || NhsNumber::isVisibleTo($request)
                ? $this->message_text
                : NhsNumbersInText::mask($this->message_text),
            'result' => $this->result->value,
            'failure_reason' => $this->failure_reason?->value,
            'sent_on' => $this->sent_on,
            'portal_reference' => $this->portal_reference,
            'note' => $this->note,
            'sent_by' => $this->sentBy->full_name,
            'created_at' => $this->created_at->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
        ];
    }
}
