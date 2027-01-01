<?php

namespace App\Domains\Users\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A staff user for Administrators. Never add a password, a token or a link here.
 *
 * @mixin User
 */
class StaffResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'role' => ['code' => $this->type->code, 'name' => $this->type->name],
            'status' => $this->status->value,
        ];
    }
}
