<?php

namespace Tests\Feature\Schedule;

use App\Shared\Exceptions\ApiException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ChangeAssignmentTest extends ScheduleTestCase
{
    public function test_another_rider_gets_the_delivery(): void
    {
        $leila = $this->newRider();
        $sam = $this->newRider('Sam Carter');
        $delivery = $this->assignedDelivery($leila);

        $this->reassigning($delivery, $sam, ['reason' => "  Vehicle \n problem "])->assertOk()
            ->assertJsonPath('message', 'DR-1001 is moved to Sam Carter')
            ->assertJsonPath('data.delivery.status', 'rider_assigned')
            ->assertJsonPath('data.delivery.version', 3);

        $delivery->refresh();
        $this->assertSame($sam->id, $delivery->assignment()->rider_id);
        $this->assertSame(['2026-12-28', ['from' => '09:00', 'to' => '13:00']], [$delivery->delivery_date, $delivery->slot()]);

        // The history has both, without the contact number.
        $answer = $this->browser->get(self::DELIVERIES."/{$delivery->id}")->assertOk()
            ->assertJsonPath('data.delivery.slot', ['from' => '09:00', 'to' => '13:00'])
            ->assertJsonPath('data.delivery.assignments.0', [
                'rider' => ['id' => $leila->id, 'rider_code' => 'RD-1001', 'full_name' => 'Leila Hassan', 'rider_type' => 'in_house'],
                'assigned_at' => '2026-12-22T11:15:00+00:00',
                'assigned_by' => $this->user->full_name,
                'ended_at' => '2026-12-22T11:15:00+00:00',
                'end_kind' => 'reassigned',
                'end_reason' => 'Vehicle problem',
                'ended_by' => $this->user->full_name,
            ])
            ->assertJsonPath('data.delivery.assignments.1.ended_at', null);
        $this->assertStringNotContainsString('7700900321', $answer->getContent());
    }

    public function test_a_reassignment_that_is_not_possible(): void
    {
        $leila = $this->newRider();
        $sam = $this->newRider('Sam Carter');
        $delivery = $this->assignedDelivery($leila);

        $this->reassigning($delivery, null, ['reason' => ' '])->assertUnprocessable()
            ->assertJsonPath('errors', ['rider_id' => ['Choose the new rider.'], 'reason' => ['Enter the reason.']]);
        $this->reassigning($delivery, $leila)->assertUnprocessable()->assertJsonValidationErrors('rider_id');
        $this->reassigning($delivery, $sam, ['reason' => 'For 999 000 0018'])->assertUnprocessable()
            ->assertJsonPath('errors.reason.0', 'Remove the NHS number.');
        $this->reassigning($delivery, $sam, ['version' => 1])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->reassigning($this->newDelivery(), $sam)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->reassigning($this->moveTo($delivery, 'out_for_delivery'), $sam)->assertConflict()
            ->assertJsonPath('message', 'This is not possible any more. The delivery is now: Out for delivery.');

        $this->assertSame($leila->id, $delivery->refresh()->assignment()->rider_id);
    }

    public function test_another_date_removes_the_rider_slot_and_list(): void
    {
        $delivery = $this->newDelivery();
        $this->browser->post(self::LISTS, [
            'delivery_type' => 'normal', 'delivery_date' => '2026-12-28', 'delivery_ids' => [$delivery->id],
        ])->assertCreated();
        $this->assigning([$delivery], $this->newRider())->assertCreated();
        $url = self::SCHEDULE."/deliveries/{$delivery->id}/change-date";

        foreach (['2026-12-28', '2026-12-21', '2027-02-21', '9999-12-31', 'soon', null] as $date) {
            $this->browser->post($url, ['version' => 2, 'delivery_date' => $date])->assertUnprocessable()->assertJsonValidationErrors('delivery_date');
        }
        $this->browser->post($url, ['version' => 1, 'delivery_date' => '2026-12-29'])->assertConflict();
        $this->browser->post($url, ['version' => 2, 'delivery_date' => '2026-12-29'])->assertOk()
            ->assertJsonPath('data.delivery.status', 'scheduled');

        $delivery->refresh();
        $this->assertSame(['2026-12-29', null, null, null], [
            $delivery->delivery_date, $delivery->slot(), $delivery->delivery_list_id, $delivery->assignment(),
        ]);
        $this->assertSame('date_changed', $delivery->newestAssignment->end_kind->value);
        $this->assertNull($delivery->cancelledAssignment());
        $this->assertSame(['2026-12-28', '2026-12-29'], $delivery->events->last()->details['delivery_date']);
        $this->browser->post($url, ['version' => 3, 'delivery_date' => '2026-12-30'])->assertConflict();
    }

    public function test_a_same_day_delivery_has_no_other_date(): void
    {
        $delivery = $this->assignedDelivery($this->newRider(), ['delivery_type' => 'same_day']);

        $this->browser->post(self::SCHEDULE."/deliveries/{$delivery->id}/change-date", ['version' => 2, 'delivery_date' => '2026-12-29'])
            ->assertUnprocessable()->assertJsonPath('errors.delivery_date.0', 'A same-day delivery is always today.');
    }

    public function test_a_rider_cancels_before_pickup(): void
    {
        $sam = $this->newRider('Sam Carter');
        $delivery = $this->riderCancels($this->assignedDelivery($sam), $sam);

        $this->assertSame('scheduled', $delivery->status->value);
        $this->assertSame(['from' => '09:00', 'to' => '13:00'], $delivery->slot());

        // On every day, so that staff who look at today see it too.
        $badge = ['rider' => 'Sam Carter', 'reason' => 'Vehicle problem', 'cancelled_at' => '2026-12-22T11:15:00+00:00'];
        $this->browser->get(self::SCHEDULE)->assertOk()
            ->assertJsonCount(0, 'data.deliveries')
            ->assertJsonPath('data.cancelled_by_riders.0.rider_cancelled', $badge)
            ->assertJsonPath('data.cancelled_by_riders.0.rider', null);

        $this->assigning([$delivery], $sam)->assertCreated();
        $this->browser->get(self::SCHEDULE.'?date=2026-12-28')->assertOk()
            ->assertJsonCount(0, 'data.cancelled_by_riders')
            ->assertJsonPath('data.deliveries.0.rider_cancelled', null)
            ->assertJsonPath('data.deliveries.0.rider.full_name', 'Sam Carter');
    }

    public function test_only_its_rider_can_cancel_and_only_before_pickup(): void
    {
        $sam = $this->newRider('Sam Carter');
        $delivery = $this->assignedDelivery($sam);

        try {
            $this->riderCancels($delivery, $this->newRider());
            $this->fail('Another rider cancelled it.');
        } catch (ModelNotFoundException) {
            $this->assertSame('rider_assigned', $delivery->refresh()->status->value);
        }

        $this->moveTo($delivery, 'out_for_delivery');
        $this->expectException(ApiException::class);
        $this->riderCancels($delivery, $sam);
    }

    public function test_an_edited_date_clears_the_slot_that_a_rider_left(): void
    {
        $sam = $this->newRider('Sam Carter');
        $delivery = $this->riderCancels($this->assignedDelivery($sam), $sam);

        $this->editing($delivery, ['delivery_date' => '2026-12-30'])->assertOk();

        $this->assertNull($delivery->refresh()->slot());
    }
}
