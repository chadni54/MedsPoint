<?php

namespace App\Domains\Authentication\Repositories;

use App\Domains\Authentication\Enums\AuthEventType;
use App\Domains\Authentication\Models\AuthEvent;
use App\Models\User;

class AuthEventRepository
{
    /**
     * Never pass a password, PIN, token or an unknown typed email in the details.
     *
     * @param  ?User  $user  The account, or null when the typed email is unknown.
     * @param  ?User  $doneBy  The signed-in person who did it, if any.
     * @param  array<string, mixed>  $details
     */
    public function record(
        AuthEventType $event,
        ?User $user,
        ?User $doneBy = null,
        array $details = [],
        ?string $ip = null,
    ): void {
        (new AuthEvent)->forceFill([
            'event' => $event,
            'user_id' => $user?->id,
            'done_by' => $doneBy?->id,
            'details' => $details ?: null,
            'ip_address' => $ip,
        ])->save();
    }
}
