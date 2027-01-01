<?php

namespace App\Domains\ActivityLogs\Resources;

use App\Domains\ActivityLogs\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ActivityLog */
class ActivityLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'occurred_at' => $this->occurred_at->toIso8601String(),
            'user_name' => $this->user_name,
            'role' => $this->role?->name,
            'module' => $this->module->label(),
            'action' => $this->action->label(),
            'record' => $this->record_label === null ? null : [
                'label' => $this->record_label,
                'type' => $this->record_type,
                'id' => $this->record_id,
            ],
        ];
    }
}
