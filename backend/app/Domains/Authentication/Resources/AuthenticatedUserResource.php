<?php

namespace App\Domains\Authentication\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class AuthenticatedUserResource extends JsonResource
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
            'phone' => $this->phone,
            'user_type' => ['code' => $this->type->code, 'name' => $this->type->name],
            'permissions' => $this->permissionCodes(),
        ];
    }
}
