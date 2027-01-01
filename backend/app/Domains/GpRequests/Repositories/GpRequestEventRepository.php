<?php

namespace App\Domains\GpRequests\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\GpRequests\Enums\RequestEventType;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestEvent;
use App\Models\User;

class GpRequestEventRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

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

        $action = match ($event) {
            RequestEventType::Created => ActivityAction::GpRequestsCreated,
            RequestEventType::Edited => ActivityAction::GpRequestsChanged,
            RequestEventType::Sent => ActivityAction::GpRequestsSent,
            RequestEventType::EmailFailed => ActivityAction::GpRequestsEmailFailed,
            RequestEventType::DecisionSaved => ActivityAction::GpRequestsDecisionSaved,
            RequestEventType::DecisionCorrected => ActivityAction::GpRequestsDecisionCorrected,
            RequestEventType::PatientTold => ActivityAction::GpRequestsPatientTold,
        };
        // A decision is about the health of a patient, so the log says only that there is one.
        $changes = match ($event) {
            RequestEventType::Edited => $details,
            RequestEventType::Sent => ['send_method' => [null, $details['method']]],
            default => [],
        };
        $this->activity->record($action, $user, new ActivityRecord($request->request_code, 'gp_request', $request->id), $changes);
    }
}
