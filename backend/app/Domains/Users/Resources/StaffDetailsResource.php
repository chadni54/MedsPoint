<?php

namespace App\Domains\Users\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
class StaffDetailsResource extends StaffResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'status_changed_at' => $this->status_changed_at?->toIso8601String(),
            'sign_in_blocked_until' => $this->isSignInBlocked() ? $this->locked_until->toIso8601String() : null,
            'added_by' => $this->addedBy?->full_name,
            'created_at' => $this->created_at->toIso8601String(),
            'version' => $this->version,
        ];
    }
}
