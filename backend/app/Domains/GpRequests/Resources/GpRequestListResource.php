<?php

namespace App\Domains\GpRequests\Resources;

use App\Domains\GpRequests\Models\GpRequest;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GpRequest */
class GpRequestListResource extends JsonResource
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
            'patient' => ['id' => $patient->id, 'full_name' => $patient->full_name],
            'source' => $this->source?->value,
            'first_medicine' => $this->items->first()?->label(),
            'item_count' => $this->items->count(),
            'gp_surgery' => ['id' => $this->surgery->id, 'name' => $this->surgery->name],
            'gp' => $this->gp === null ? null : ['id' => $this->gp->id, 'full_name' => $this->gp->full_name],
            'requested_at' => $this->requested_at->toIso8601String(),
            'status' => $this->status->value,
            'is_being_sent' => $this->isBeingSent(),
            'is_review_due' => $this->reviewWasDueOn() !== null,
            'is_too_early' => $this->isTooEarly(),
            'send_method' => $this->send_method?->value,
            'sent_on' => $this->sent_on,
            'days_waiting' => self::daysWaiting($this->resource),
            'version' => $this->version,
            'rejections' => $this->when($this->status->hasRejection(), fn () => GpRequestItemResource::collection(
                $this->items->whereNotNull('rejection_reason')->values(),
            )),
            'order' => $this->order?->only(['id', 'order_code']),
            'is_patient_told' => $this->patient_told_at !== null,
        ];
    }

    /** Only information: nothing marks a request as late (GP-33). */
    public static function daysWaiting(GpRequest $request): ?int
    {
        if ($request->status->canBeSent() || $request->status->isDecided()) {
            return null;
        }

        return (int) CarbonImmutable::parse($request->sent_on)->diffInDays(CarbonImmutable::parse(UkDate::today()));
    }
}
