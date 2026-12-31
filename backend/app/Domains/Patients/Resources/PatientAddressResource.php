<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Models\PatientAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PatientAddress */
class PatientAddressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'address' => $this->address,
            'postcode' => $this->postcode,
            'label' => $this->label,
            'is_primary' => $this->is_primary,
        ];
    }
}
