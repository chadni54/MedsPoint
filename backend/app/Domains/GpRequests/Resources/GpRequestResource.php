<?php

namespace App\Domains\GpRequests\Resources;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/** @mixin GpRequest */
class GpRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $patient = $this->currentPatient();

        return [
            'id' => $this->id,
            'request_code' => $this->request_code,
            'status' => $this->status->value,
            'version' => $this->version,
            'is_being_sent' => $this->isBeingSent(),
            'patient' => [
                'id' => $patient->id,
                'patient_code' => $patient->patient_code,
                'full_name' => $patient->full_name,
                'nhs_number' => NhsNumber::for($request, $patient->nhs_number),
                'mobile' => $patient->mobile,
            ],
            'source' => $this->source?->value,
            'requested_at' => $this->requested_at->toIso8601String(),
            'created_by' => $this->createdBy?->full_name,
            'gp_surgery' => [
                'id' => $this->surgery->id,
                'name' => $this->surgery->name,
                'is_active' => $this->surgery->is_active,
            ],
            'gp' => $this->gp === null ? null : ['id' => $this->gp->id, 'full_name' => $this->gp->full_name],
            'gp_email' => $this->gp_email,
            'message_to_gp' => $this->message_to_gp,
            'items' => GpRequestItemResource::collection($this->items),
            'due_date' => $this->due_date,
            'send_from' => $this->send_from,
            'review_was_due_on' => $this->reviewWasDueOn(),
            'is_too_early' => $this->isTooEarly(),
            'send_method' => $this->send_method?->value,
            'sent_on' => $this->sent_on,
            'days_waiting' => GpRequestListResource::daysWaiting($this->resource),
            // Without the email text: /sends has it.
            'last_send' => $this->lastSend === null
                ? null
                : Arr::except((new GpRequestSendResource($this->lastSend))->toArray($request), 'message_text'),
            'reply_date' => $this->reply_date,
            'reply_channel' => $this->reply_channel?->value,
            'decision_note' => $this->decision_note,
            'decided_by' => $this->decidedBy?->full_name,
            'patient_told_at' => $this->patient_told_at?->toIso8601String(),
            'patient_told_by' => $this->patientToldBy?->full_name,
            'reminder_id' => $this->reminder_id,
            'order' => $this->order?->only(['id', 'order_code']),
            'previous_request' => $this->previousRequest?->only(['id', 'request_code']),
            'copies' => $this->copies->map->only(['id', 'request_code']),
        ];
    }
}
