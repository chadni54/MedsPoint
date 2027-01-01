<?php

namespace App\Domains\Packages\Resources;

use App\Domains\Packages\Enums\PackageStatus;
use App\Domains\Packages\Support\PackageRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PackageRow */
class PackageListResource extends JsonResource
{
    /**
     * @return array<string, mixed> Without a package, id, package_code and ready_at are null.
     */
    public function toArray(Request $request): array
    {
        $patient = $this->order->currentPatient();

        return [
            'id' => $this->package?->id,
            'package_code' => $this->package?->package_code,
            'order' => $this->order->only(['id', 'order_code']),
            'patient' => $patient->only(['id', 'full_name']),
            'delivery' => $this->delivery?->only(['id', 'request_code']),
            'status' => PackageStatus::of($this->order->status)->value,
            'ready_at' => $this->package?->ready_at->toIso8601String(),
        ];
    }
}
