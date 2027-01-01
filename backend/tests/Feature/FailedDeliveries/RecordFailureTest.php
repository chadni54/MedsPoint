<?php

namespace Tests\Feature\FailedDeliveries;

use App\Domains\FailedDeliveries\Enums\FailureReason;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\FailedDeliveries\Services\FailedDeliveryService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use LogicException;

class RecordFailureTest extends FailuresTestCase
{
    public function test_staff_record_a_failed_delivery(): void
    {
        $delivery = $this->outForDelivery();

        // None of these can be chosen: the server works them out.
        $id = $this->recording($delivery, ['rider_id' => $this->newRider()->id, 'recorded_by' => $this->sam->id, 'status' => 'returned'])
            ->assertCreated()
            ->assertJsonPath('message', 'DR-1001 is recorded as failed')
            ->json('data.failure.id');

        $failure = DeliveryFailure::query()->findOrFail($id);
        $this->assertSame('failed', $delivery->refresh()->status->value);
        $this->assertSame('failed', $delivery->order->status->value);
        $this->assertSame($this->user->id, $failure->recorded_by);
        $this->assertSame($this->sam->id, $failure->assignment->rider_id);
        $this->assertSame(['2026-12-28', ['from' => '09:00', 'to' => '13:00'], '1 Test Street, Manchester'], [$failure->delivery_date, $failure->slot(), $failure->address]);
        $this->assertSame('2026-12-22 11:15:00', $failure->attempted_at->toDateTimeString());
        $this->assertDatabaseHas('order_events', ['order_id' => $delivery->order_id, 'event' => 'delivery_failed', 'done_by' => $this->user->id]);

        // Only an ID in the history, never the comment. The rider keeps the delivery.
        $event = $delivery->events()->get()->last();
        $this->assertSame(['failed', ['failure_id' => $id]], [$event->event->value, $event->details]);
        $this->assertNull($failure->assignment->ended_at);
    }

    public function test_only_a_delivery_that_is_out_can_fail(): void
    {
        $scheduled = $this->newDelivery();
        $this->recording($scheduled)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');

        $delivery = $this->assignedDelivery($this->sam);
        foreach (['rider_assigned', 'delivered', 'failed', 'returned', 'cancelled'] as $status) {
            $this->recording($this->moveTo($delivery, $status, ['cancel_reason' => $status === 'cancelled' ? 'Wrong order' : null]))
                ->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        }

        $this->recording($scheduled, ['delivery_id' => '11111111-1111-4111-8111-111111111111'])->assertNotFound();
        $this->assertDatabaseCount('delivery_failures', 0);
    }

    public function test_every_missing_field_is_named_at_once(): void
    {
        $this->browser->post(self::FAILURES)->assertUnprocessable()->assertJsonPath('errors', [
            'delivery_id' => ['Choose a delivery request.'],
            'reason' => ['Choose a reason.'],
            'attempt_date' => ['Choose the date.'],
            'attempt_time' => ['Choose the time.'],
        ]);
    }

    public function test_wrong_values_are_refused(): void
    {
        $delivery = $this->outForDelivery();
        $wrong = [
            'attempt_time' => ['11:16' => 'Choose a time that has passed.', '11:14' => 'The rider had not left yet at this time.', '25:00' => 'Choose the time.'],
            'attempt_date' => ['2026-12-23' => 'Choose today or an earlier date.', '2026-02-31' => 'Choose the date.', 'today' => 'Choose the date.'],
            'comment' => ['Call about 999 000 0018' => 'Remove the NHS number.', str_repeat('a', 251) => 'Use 250 characters or fewer.'],
            'reason' => ['lost' => 'Choose a reason.'],
        ];

        foreach ($wrong as $field => $values) {
            foreach ($values as $value => $message) {
                $this->recording($delivery, [$field => $value])->assertUnprocessable()->assertJsonPath("errors.{$field}.0", $message);
            }
            $this->recording($delivery, [$field => ['x']])->assertUnprocessable();
        }

        $this->recording($delivery, ['reason' => 'other', 'comment' => ' '])->assertJsonPath('errors.comment.0', 'Write what happened.');
        $this->assertSame('out_for_delivery', $delivery->refresh()->status->value);
    }

    public function test_the_time_is_a_uk_time(): void
    {
        // 23:45 UTC on 30 June is 00:45 on 1 July in the UK.
        $this->travelTo('2027-06-30 23:25:00');
        $this->browser->login($this->user->email)->assertOk();
        $delivery = $this->outForDelivery(changes: ['delivery_date' => '2027-07-01']);
        $this->travelTo('2027-06-30 23:45:00');

        $this->recording($delivery, ['attempt_date' => '2027-07-01', 'attempt_time' => '00:30'])->assertCreated();

        $this->assertSame('2027-06-30 23:30:00', DeliveryFailure::query()->sole()->attempted_at->toDateTimeString());
    }

    public function test_an_attempt_is_saved_once(): void
    {
        $delivery = $this->outForDelivery();
        $this->recording($delivery)->assertCreated();

        $this->recording($delivery)->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->recording($delivery->refresh())->assertConflict()
            ->assertJsonPath('message', 'This is not possible any more. The delivery is now: Failed.');
        $this->assertDatabaseCount('delivery_failures', 1);

        // Should the status ever be wrong, the database still refuses it, without showing the comment.
        $this->moveTo($delivery, 'out_for_delivery', ['status_changed_at' => now()]);
        $this->recording($delivery)->assertConflict()->assertJsonPath('message', 'This attempt is already recorded.');
    }

    public function test_only_the_rider_who_has_it_records_it_in_the_app(): void
    {
        $delivery = $this->outForDelivery();
        $service = app(FailedDeliveryService::class);

        try {
            $service->recordByRider($delivery->id, FailureReason::Refused, null, $this->newRider());
            $this->fail('Another rider could record it.');
        } catch (ModelNotFoundException) {
            $this->assertSame('out_for_delivery', $delivery->refresh()->status->value);
        }

        $failure = $service->recordByRider($delivery->id, FailureReason::Refused, 'Did not want it', $this->sam);

        $this->browser->get(self::FAILURES."/{$failure->id}")
            ->assertJsonPath('data.failure.recorded_by', null)
            ->assertJsonPath('data.failure.reason', 'refused');
    }

    public function test_the_form_has_only_deliveries_that_are_out(): void
    {
        $this->assignedDelivery($this->sam);
        $delivery = $this->outForDelivery();

        $response = $this->browser->get(self::FAILURES.'/form')
            ->assertJsonCount(1, 'data.deliveries')
            ->assertJsonPath('data.deliveries.0.id', $delivery->id)
            ->assertJsonPath('data.deliveries.0.version', $delivery->version)
            ->assertJsonPath('data.deliveries.0.patient.full_name', 'Ann Example')
            ->assertJsonPath('data.deliveries.0.rider.full_name', 'Sam Carter')
            ->assertJsonPath('data.deliveries.0.picked_up_at', '2026-12-22T11:15:00+00:00');
        $this->assertHasNoPrivateDetails($response, '1 Test Street', $this->patient->mobile);
    }

    public function test_an_attempt_cannot_be_deleted(): void
    {
        $this->expectException(LogicException::class);
        $this->failedDelivery()->delete();
    }
}
