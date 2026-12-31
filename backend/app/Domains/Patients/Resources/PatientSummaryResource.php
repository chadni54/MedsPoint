<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Enough to compare two records: used for linked records and possible duplicates.
 *
 * @mixin Patient
 */
class PatientSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_code' => $this->patient_code,
            'full_name' => $this->full_name,
            'nhs_number' => NhsNumber::for($request, $this->nhs_number),
            'mobile' => $this->mobile,
            'status' => $this->status->value,
            'addresses' => PatientAddressResource::collection($this->addresses),
        ];
    }
}
