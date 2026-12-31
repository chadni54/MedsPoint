<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Models\PatientChange;
use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PatientChange */
class PatientChangeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_code' => $this->patient->patient_code,
            'field' => $this->field,
            'old_value' => $this->value($request, $this->old_value),
            'new_value' => $this->value($request, $this->new_value),
            'changed_by' => $this->changed_by_type === PatientChange::BY_PATIENT ? 'Patient' : $this->user?->full_name,
            'source' => $this->source,
            'reference' => $this->reference,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    private function value(Request $request, ?string $value): ?string
    {
        return $this->field === 'nhs_number' && $value !== null ? NhsNumber::for($request, $value) : $value;
    }
}
