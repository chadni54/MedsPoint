<?php

namespace Tests\Feature\FailedDeliveries;

use App\Domains\Deliveries\Enums\DeliveryEventType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Repositories\DeliveryEventRepository;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Returns\Models\DeliveryReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Schedule\ScheduleTestCase;
use Tests\Support\Browser;

/** Also for Returns and Delivery history: all three need deliveries that failed. */
abstract class FailuresTestCase extends ScheduleTestCase
{
    protected const FAILURES = '/api/v1/failed-deliveries';

    protected const RETURNS = '/api/v1/returns';

    protected const HISTORY = '/api/v1/delivery-history';

    protected User $sam;

    protected function setUp(): void
    {
        parent::setUp();

        config(['failed_deliveries.limits.writes_per_minute' => 1000, 'returns.limits.writes_per_minute' => 1000]);
        $this->sam = $this->newRider('Sam Carter');
    }

    /** The rider leaves with it. The rider app will do this, with the same changes and event. */
    protected function pickUp(DeliveryRequest $delivery): DeliveryRequest
    {
        $rider = $delivery->assignments()->whereNull('ended_at')->firstOrFail()->rider;
        $this->moveTo($delivery, 'out_for_delivery', ['status_changed_at' => now()]);
        DB::table('orders')->where('id', $delivery->order_id)->update(['status' => 'out_for_delivery']);
        DB::transaction(fn () => app(DeliveryEventRepository::class)->record($delivery, DeliveryEventType::OutForDelivery, $rider));

        return $delivery;
    }

    /** @param array<string, mixed> $changes */
    protected function outForDelivery(?User $rider = null, array $changes = []): DeliveryRequest
    {
        return $this->pickUp($this->assignedDelivery($rider ?? $this->sam, $changes));
    }

    /** @param array<string, mixed> $changes */
    protected function recording(?DeliveryRequest $delivery, array $changes = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::FAILURES, [
            'delivery_id' => $delivery?->id,
            'version' => $delivery?->version,
            'reason' => 'no_one_home',
            'attempt_date' => '2026-12-22',
            'attempt_time' => '11:15',
            'comment' => 'Rang the side door twice',
            ...$changes,
        ]);
    }

    /** @param array<string, mixed> $changes */
    protected function failedDelivery(?User $rider = null, array $changes = []): DeliveryFailure
    {
        $id = $this->recording($this->outForDelivery($rider), $changes)->assertCreated()->json('data.failure.id');

        return DeliveryFailure::query()->findOrFail($id);
    }

    /** @param array<string, mixed> $changes */
    protected function rescheduling(DeliveryFailure $failure, ?User $rider, array $changes = []): TestResponse
    {
        $delivery = $failure->delivery()->firstOrFail();

        return $this->browser->post(self::FAILURES."/{$failure->id}/reschedule", [
            'version' => $delivery->version,
            'delivery_date' => '2026-12-23',
            'slot_from' => '14:00',
            'slot_to' => '18:00',
            'rider_id' => $rider?->id,
            'address' => $delivery->address,
            'postcode' => $delivery->postcode,
            'note' => $delivery->note,
            ...$changes,
        ]);
    }

    protected function startingReturn(DeliveryFailure $failure): TestResponse
    {
        return $this->browser->post(self::FAILURES."/{$failure->id}/return", ['version' => $failure->delivery()->firstOrFail()->version]);
    }

    protected function startedReturn(?DeliveryFailure $failure = null): DeliveryReturn
    {
        $failure ??= $this->failedDelivery();
        $this->startingReturn($failure)->assertOk();

        return $failure->packageReturn()->firstOrFail();
    }

    /** @param array<string, mixed> $changes */
    protected function confirming(DeliveryReturn $return, array $changes = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::RETURNS."/{$return->id}/confirm", ['is_checked' => true, 'comment' => null, ...$changes]);
    }

    protected function assertHasNoPrivateDetails(TestResponse $response, string ...$also): void
    {
        foreach (['9990000018', 'nhs_number', 'Amlodipine', ...$also] as $text) {
            $this->assertStringNotContainsString($text, $response->assertOk()->getContent());
        }
    }
}
