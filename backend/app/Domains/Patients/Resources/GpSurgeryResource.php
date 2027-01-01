<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Models\GpSurgery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GpSurgery */
class GpSurgeryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_active' => $this->is_active,
            'version' => $this->version,
            'gps' => GpResource::collection($this->gps),
        ];
    }
}
