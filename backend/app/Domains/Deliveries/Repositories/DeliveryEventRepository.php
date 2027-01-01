<?php

namespace App\Domains\Deliveries\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Enums\ActivityModule;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Deliveries\Enums\DeliveryEventType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Models\DeliveryRequestEvent;
use App\Domains\Returns\Models\DeliveryReturn;
use App\Domains\Schedule\Enums\AssignmentEnd;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;

class DeliveryEventRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /** @param array<string, mixed> $details Never a name, an address or a note. */
    public function record(DeliveryRequest $delivery, DeliveryEventType $event, User $user, array $details = []): void
    {
        (new DeliveryRequestEvent)->forceFill([
            'delivery_request_id' => $delivery->id,
            'event' => $event,
            'details' => $details === [] ? null : $details,
            'done_by' => $user->id,
        ])->save();

        $action = $this->action($event);

        if ($action !== null) {
            $this->activity->record($action, $user, $this->recordOf($action, $delivery, $details), $this->changes($event, $delivery, $details));
        }
    }

    private function action(DeliveryEventType $event): ?ActivityAction
    {
        return match ($event) {
            DeliveryEventType::Created => ActivityAction::DeliveriesCreated,
            DeliveryEventType::Edited => ActivityAction::DeliveriesChanged,
            DeliveryEventType::Cancelled => ActivityAction::DeliveriesCancelled,
            DeliveryEventType::OutForDelivery => ActivityAction::DeliveriesPickedUp,
            DeliveryEventType::Delivered => ActivityAction::DeliveriesDelivered,
            DeliveryEventType::DeliveredToNeighbour => ActivityAction::DeliveriesDeliveredToNeighbour,
            DeliveryEventType::RiderCancelled => ActivityAction::DeliveriesCancelledByRider,
            DeliveryEventType::RiderAssigned => ActivityAction::ScheduleRiderAssigned,
            DeliveryEventType::Reassigned => ActivityAction::ScheduleRiderChanged,
            DeliveryEventType::Unassigned => ActivityAction::ScheduleRiderRemoved,
            DeliveryEventType::Failed => ActivityAction::FailedDeliveriesRecorded,
            DeliveryEventType::Rescheduled => ActivityAction::FailedDeliveriesRescheduled,
            DeliveryEventType::ReturnStarted => ActivityAction::FailedDeliveriesReturnStarted,
            DeliveryEventType::BroughtBack => ActivityAction::ReturnsBroughtBack,
            DeliveryEventType::Returned => ActivityAction::ReturnsConfirmed,
            // One entry of the list names all its requests.
            DeliveryEventType::Listed, DeliveryEventType::Unlisted => null,
        };
    }

    /** @param array<string, mixed> $details */
    private function recordOf(ActivityAction $action, DeliveryRequest $delivery, array $details): ActivityRecord
    {
        return match (true) {
            $action->module() === ActivityModule::Returns => new ActivityRecord(
                DeliveryReturn::query()->findOrFail($details['return_id'])->failure->delivery->package->package_code, 'return', $details['return_id'],
            ),
            isset($details['return_id']) => new ActivityRecord($delivery->request_code, 'return', $details['return_id']),
            isset($details['failure_id']) => new ActivityRecord($delivery->request_code, 'failed_delivery', $details['failure_id']),
            default => new ActivityRecord($delivery->request_code, 'delivery', $delivery->id),
        };
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array<string, array<mixed>>
     */
    private function changes(DeliveryEventType $event, DeliveryRequest $delivery, array $details): array
    {
        $rider = fn () => DeliveryAssignment::query()->with('rider')->findOrFail($details['assignment_id'])->rider->full_name;
        $date = array_filter(['delivery_date' => $details['delivery_date'] ?? null]);

        return match ($event) {
            // Every field that changed, and for the type and date the values too.
            DeliveryEventType::Edited => [
                ...array_fill_keys($details['fields'], []),
                ...array_intersect_key($details, ['delivery_type' => true, 'delivery_date' => true]),
            ],
            DeliveryEventType::RiderAssigned => ['rider' => [null, $rider()]],
            DeliveryEventType::Reassigned => ['rider' => [$this->previousRider($delivery), $rider()]],
            DeliveryEventType::Unassigned => ['rider' => [$rider(), null], ...$date],
            DeliveryEventType::Rescheduled => ['rider' => [null, $rider()], ...$date],
            default => [],
        };
    }

    private function previousRider(DeliveryRequest $delivery): ?string
    {
        return DeliveryAssignment::query()
            ->with('rider')
            ->where('delivery_request_id', $delivery->id)
            ->where('end_kind', AssignmentEnd::Reassigned)
            ->orderByDesc('ended_at')
            ->orderByDesc('id')
            ->first()?->rider->full_name;
    }
}
