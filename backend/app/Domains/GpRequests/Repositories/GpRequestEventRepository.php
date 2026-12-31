<?php

namespace App\Domains\GpRequests\Repositories;

use App\Domains\GpRequests\Enums\RequestEventType;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestEvent;
use App\Models\User;

class GpRequestEventRepository
{
    /**
     * @param  array<string, mixed>  $details  Never an NHS number.
     * @param  ?User  $user  Null when the system did it.
     */
    public function record(GpRequest $request, RequestEventType $event, ?User $user, array $details = []): void
    {
        (new GpRequestEvent)->forceFill([
            'gp_request_id' => $request->id,
            'event' => $event,
            'details' => $details === [] ? null : $details,
            'done_by' => $user?->id,
        ])->save();
    }
}
