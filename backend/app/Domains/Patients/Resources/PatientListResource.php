<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Support\NhsNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Patient */
class PatientListResource extends JsonResource
{
    public function __construct(
        Patient $patient,
        private readonly bool $isPossibleDuplicate,
        private readonly ?string $nextReminderOn,
    ) {
        parent::__construct($patient);
    }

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
            'gp_surgery' => ['id' => $this->surgery->id, 'name' => $this->surgery->name],
            'gp' => $this->gp === null ? null : ['id' => $this->gp->id, 'full_name' => $this->gp->full_name],
            'prescription_type' => $this->prescription_type->value,
            'status' => $this->status->value,
            'next_reminder_on' => $this->nextReminderOn,
            'has_address' => $this->addresses_exists,
            'is_possible_duplicate' => $this->isPossibleDuplicate,
        ];
    }
}
