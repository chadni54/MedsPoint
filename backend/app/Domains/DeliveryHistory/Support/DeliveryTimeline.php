<?php

namespace App\Domains\DeliveryHistory\Support;

use App\Domains\Deliveries\Enums\DeliveryEventType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Models\DeliveryRequestEvent;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Orders\Models\OrderEvent;
use App\Domains\Returns\Models\DeliveryReturn;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Shared\Support\UkDate;
use Illuminate\Support\Collection;

/**
 * The status history of one delivery, oldest first. The order is the one in which things were
 * saved and not the time: an attempt is often recorded later than it was made.
 */
class DeliveryTimeline
{
    /** @var Collection<string, DeliveryAssignment> */
    private Collection $assignments;

    /** @var Collection<string, DeliveryFailure> */
    private Collection $failures;

    /** @var Collection<string, DeliveryReturn> */
    private Collection $returns;

    /** @param DeliveryRequest $delivery With the relations of DeliveryHistoryRepository::detailsOrFail(). */
    public function __construct(private readonly DeliveryRequest $delivery)
    {
        $this->assignments = $delivery->assignments->keyBy('id');
        $this->failures = $delivery->failures->keyBy('id');
        $this->returns = $delivery->failures->pluck('packageReturn')->filter()->keyBy('id');
    }

    /** @return list<array<string, mixed>> */
    public function lines(): array
    {
        $ofOrder = $this->delivery->order->events
            ->whereIn('event', [OrderEventType::Received, OrderEventType::Packed])
            ->map(fn (OrderEvent $event) => $this->line($event, $event->event === OrderEventType::Received ? 'received' : 'packed'));

        return $ofOrder->toBase()
            ->concat($this->delivery->events->map($this->lineOf(...))->filter())
            ->values()
            ->all();
    }

    /**
     * No "default" on purpose: a new kind of event must be added here.
     *
     * @return ?array<string, mixed> Null for what is only on the page of the request.
     */
    private function lineOf(DeliveryRequestEvent $event): ?array
    {
        return match ($event->event) {
            DeliveryEventType::Edited, DeliveryEventType::Listed, DeliveryEventType::Unlisted => null,
            DeliveryEventType::Created => $this->line($event, 'scheduled'),
            // The rider of that moment, and not who assigned.
            DeliveryEventType::RiderAssigned, DeliveryEventType::Reassigned => $this->line($event, $event->event->value, [
                'person' => $this->assignmentOf($event)?->rider->full_name,
            ]),
            DeliveryEventType::RiderCancelled => $this->line($event, 'rider_cancelled', [
                'comment' => $this->assignmentOf($event)?->end_reason,
            ]),
            DeliveryEventType::Unassigned => $this->line($event, 'unassigned', ['for_date' => $event->details['delivery_date'][1]]),
            DeliveryEventType::Failed => $this->failed($event),
            DeliveryEventType::Rescheduled => $this->rescheduled($event),
            DeliveryEventType::BroughtBack => $this->line($event, 'brought_back', ['comment' => $this->returnOf($event)?->rider_comment]),
            DeliveryEventType::Returned => $this->line($event, 'returned', ['comment' => $this->returnOf($event)?->staff_comment]),
            // Without the neighbour's name.
            DeliveryEventType::DeliveredToNeighbour => $this->line($event, 'delivered_to_neighbour', ['door' => $this->delivery->neighbour_door]),
            DeliveryEventType::ReturnStarted, DeliveryEventType::OutForDelivery,
            DeliveryEventType::Delivered, DeliveryEventType::Cancelled => $this->line($event, $event->event->value),
        };
    }

    /** @return array<string, mixed> */
    private function failed(DeliveryRequestEvent $event): array
    {
        $failure = $this->failures->get($event->details['failure_id'] ?? '');

        return $failure === null ? $this->line($event, 'failed') : $this->line($event, 'failed', [
            'at' => $failure->attempted_at->toIso8601String(),
            'person' => $failure->assignment->rider->full_name,
            'reason' => $failure->reason->value,
            'comment' => $failure->comment,
            'recorded_by' => $failure->recordedByStaff(),
        ]);
    }

    /** @return array<string, mixed> */
    private function rescheduled(DeliveryRequestEvent $event): array
    {
        $new = $this->assignmentOf($event);
        $old = $this->failures->get($event->details['failure_id'] ?? '')?->assignment;

        return $this->line($event, 'rescheduled', [
            'for_date' => $event->details['delivery_date'][1],
            'new_rider' => $new?->rider_id === $old?->rider_id ? null : $new?->rider->full_name,
        ]);
    }

    private function assignmentOf(DeliveryRequestEvent $event): ?DeliveryAssignment
    {
        return $this->assignments->get($event->details['assignment_id'] ?? '');
    }

    private function returnOf(DeliveryRequestEvent $event): ?DeliveryReturn
    {
        return $this->returns->get($event->details['return_id'] ?? '');
    }

    /**
     * @param  array<string, ?string>  $details  Empty ones are left out.
     * @return array<string, mixed>
     */
    private function line(DeliveryRequestEvent|OrderEvent $event, string $kind, array $details = []): array
    {
        return [
            'kind' => $kind,
            'at' => $event->created_at->toIso8601String(),
            'person' => $event->doneBy?->full_name,
            ...array_filter($details, fn (?string $value) => $value !== null),
        ];
    }

    /** HIS-12: null while nothing failed. */
    public function firstAttemptOn(): ?string
    {
        $first = $this->delivery->failures->first();

        return $first === null ? null : UkDate::of($first->attempted_at);
    }
}
