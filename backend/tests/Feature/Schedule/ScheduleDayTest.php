<?php

namespace Tests\Feature\Schedule;

use App\Models\User;

class ScheduleDayTest extends ScheduleTestCase
{
    public function test_the_numbers_of_a_rider(): void
    {
        $leila = $this->newRider();
        $sam = $this->newRider('Sam Carter');
        $this->moveTo($this->assignedDelivery($leila), 'delivered');
        $this->moveTo($this->assignedDelivery($leila), 'failed');
        $late = $this->newDelivery();
        $this->assigning([$late], $leila, ['slot_from' => '14:00', 'slot_to' => '18:00'])->assertCreated();
        // Moved and cancelled ones do not count.
        $this->reassigning($this->assignedDelivery($leila), $sam)->assertOk();
        $this->riderCancels($this->assignedDelivery($leila), $leila);
        // Nor does another day.
        $this->assignedDelivery($leila, ['delivery_date' => '2026-12-29']);

        foreach ([self::SCHEDULE, self::SCHEDULE.'/riders'] as $url) {
            $this->browser->get("{$url}?date=2026-12-28")->assertOk()
                ->assertJsonPath('data.riders.0', [
                    'id' => $leila->id, 'rider_code' => 'RD-1001', 'full_name' => 'Leila Hassan', 'rider_type' => 'in_house',
                    'status' => 'active', 'is_available' => true, 'is_pin_locked' => false,
                    'deliveries' => ['count' => 3, 'from' => '09:00', 'to' => '18:00'],
                ])
                ->assertJsonPath('data.riders.1.deliveries.count', 1);
        }

        $this->browser->get(self::SCHEDULE)->assertJsonPath('data.date', '2026-12-22')
            ->assertJsonPath('data.riders.0.deliveries', ['count' => 0, 'from' => null, 'to' => null]);
    }

    public function test_an_inactive_rider_is_shown_only_on_a_day_with_deliveries(): void
    {
        $rider = $this->newRider();
        $this->moveTo($this->assignedDelivery($rider), 'delivered');
        $rider->forceFill(['status' => 'inactive'])->save();

        $this->browser->get(self::SCHEDULE)->assertJsonCount(0, 'data.riders');
        $this->browser->get(self::SCHEDULE.'?date=2026-12-28')->assertJsonPath('data.riders.0.status', 'inactive');
    }

    public function test_deliveries_that_need_a_rider_come_first(): void
    {
        $sam = $this->newRider('Sam Carter');
        $assigned = $this->assignedDelivery($sam);
        $early = $this->newDelivery();
        $this->assigning([$early], $sam, ['slot_from' => '08:00', 'slot_to' => '09:00'])->assertCreated();
        $scheduled = $this->newDelivery();
        $cancelledByRider = $this->riderCancels($this->assignedDelivery($sam), $sam);
        $this->cancelling($this->newDelivery())->assertOk();

        $codes = $this->browser->get(self::SCHEDULE.'?date=2026-12-28')->assertOk()->json('data.deliveries.*.request_code');

        $this->assertSame(array_column([$cancelledByRider, $scheduled, $early, $assigned], 'request_code'), $codes);
    }

    public function test_only_a_near_date_is_accepted(): void
    {
        foreach (['9999-12-31', '2027-02-21', '2025-12-20', '22/12/2026', 'x'] as $date) {
            $this->browser->get(self::SCHEDULE.'?date='.urlencode($date))->assertUnprocessable()->assertJsonValidationErrors('date');
        }
        $this->browser->get(self::SCHEDULE.'?date[]=2026-12-22')->assertUnprocessable();
        $this->browser->get(self::SCHEDULE.'?date=2027-02-20')->assertOk();
    }

    public function test_more_rows_need_no_more_queries(): void
    {
        $load = fn () => $this->browser->get(self::SCHEDULE.'?date=2026-12-28')->assertOk();
        $sam = $this->newRider('Sam Carter');
        $this->assignedDelivery($sam);
        $this->riderCancels($this->assignedDelivery($sam), $sam);
        $before = $this->queriesOf($load);
        $this->assignedDelivery($this->newRider());
        $this->assignedDelivery($sam);
        $this->riderCancels($this->assignedDelivery($sam), $sam);

        $this->assertSame($before, $this->queriesOf($load));
    }

    public function test_every_route_checks_its_permission(): void
    {
        $delivery = self::SCHEDULE.'/deliveries/'.$this->newDelivery()->id;

        $this->assertRoutesAreProtected('Schedule', [
            'deliveries.view' => [['get', self::SCHEDULE]],
            'deliveries.assign' => [['get', self::SCHEDULE.'/riders'], ['post', self::SCHEDULE.'/assignments'], ['post', "{$delivery}/reassign"]],
            'deliveries.edit' => [['post', "{$delivery}/change-date"]],
        ]);
    }

    public function test_no_medicine_nhs_number_or_contact_number(): void
    {
        $sam = $this->newRider('Sam Carter');
        $this->riderCancels($this->assignedDelivery($sam), $sam);
        $this->assignedDelivery($sam);

        foreach (['?date=2026-12-28', '/riders'] as $path) {
            $text = $this->browser->get(self::SCHEDULE.$path)->assertOk()->getContent();

            foreach (['Amlodipine', '0018', 'nhs', '7700900', 'pin_hash', 'email'] as $secret) {
                $this->assertStringNotContainsString($secret, $text);
            }
        }
    }

    public function test_deliveries_stay_when_the_rider_is_not_available_any_more(): void
    {
        $rider = $this->newRider();
        $delivery = $this->assignedDelivery($rider);
        $rider->riderProfile->forceFill(['is_available' => false])->save();

        $this->assertSame($rider->id, $delivery->refresh()->assignment()->rider_id);
        $this->assertInstanceOf(User::class, $delivery->assignment()->rider);
    }
}
