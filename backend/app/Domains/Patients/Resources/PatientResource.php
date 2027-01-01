<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Patients\Support\PatientProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property PatientProfile $resource */
class PatientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $patient = $this->resource->patient;

        return [
            'id' => $patient->id,
            'patient_code' => $patient->patient_code,
            'nhs_number' => NhsNumber::for($request, $patient->nhs_number),
            'full_name' => $patient->full_name,
            'mobile' => $patient->mobile,
            'email' => $patient->email,
            'gp_surgery' => [
                'id' => $patient->surgery->id,
                'name' => $patient->surgery->name,
                'email' => $patient->surgery->email,
                'is_active' => $patient->surgery->is_active,
            ],
            'gp' => $patient->gp === null ? null : [
                'id' => $patient->gp->id,
                'full_name' => $patient->gp->full_name,
                'is_active' => $patient->gp->is_active,
            ],
            'prescription_type' => $patient->prescription_type->value,
            'next_gp_review' => $patient->next_gp_review,
            'rxweb_reference' => $patient->rxweb_reference,
            'delivery_note' => $patient->delivery_note,
            'reminders_allowed' => $patient->reminders_allowed,
            'status' => $patient->status->value,
            'version' => $patient->version,
            'created_by' => $patient->addedBy->full_name,
            'created_at' => $patient->created_at->toIso8601String(),
            'addresses' => PatientAddressResource::collection($patient->addresses),
            'linked_records' => PatientSummaryResource::collection($this->resource->linkedRecords),
            'possible_duplicates' => PatientSummaryResource::collection($this->resource->possibleDuplicates),
        ];
    }
}
