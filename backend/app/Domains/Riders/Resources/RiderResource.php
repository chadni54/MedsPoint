<?php

namespace App\Domains\Riders\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * One rider for the people who manage riders. Never add a PIN here: only the answer that makes
 * one has it.
 *
 * @mixin User
 */
class RiderResource extends RiderSummaryResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->riderProfile;

        return [
            ...parent::toArray($request),
            'phone' => $this->phone,
            'status' => $this->status->value,
            'pin_status' => $profile->pinStatus()->value,
            'is_available' => $profile->is_available,
            'availability_changed_at' => $profile->availability_changed_at?->toIso8601String(),
            'version' => $profile->version,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
