<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Models\Gp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Gp */
class GpResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'is_active' => $this->is_active,
        ];
    }
}
