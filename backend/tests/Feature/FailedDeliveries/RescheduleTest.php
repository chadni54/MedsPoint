<?php

namespace Tests\Feature\FailedDeliveries;

use App\Domains\Authentication\Enums\UserStatus;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

class RescheduleTest extends FailuresTestCase
{
    public function test_staff_plan_the_same_request_again(): void
    {
        $leila = $this->newRider();
        $delivery = $this->outForDelivery();
        $list = $this->browser->post(self::LISTS, ['delivery_type' => 'normal', 'delivery_date' => '2026-12-28', 'delivery_ids' => [$this->newDelivery()->id]])->json('data.list.id');
        $this->moveTo($delivery, 'out_for_delivery', ['delivery_list_id' => $list]);
        $this->recording($delivery)->assertCreated();
        $failure = $delivery->failures()->sole();

        $this->rescheduling($failure, $leila, ['address' => '7 Right Road, Manchester', 'postcode' => 'm1 1ae', 'note' => ''])
            ->assertOk()->assertJsonPath('message', 'DR-1001 is rescheduled for 23/12/2026');

        $delivery->refresh();
        $this->assertSame(
            ['rider_assigned', '2026-12-23', ['from' => '14:00', 'to' => '18:00'], null, '7 Right Road, Manchester', 'M1 1AE', null],
            [$delivery->status->value, $delivery->delivery_date, $delivery->slot(), $delivery->delivery_list_id, $delivery->address, $delivery->postcode, $delivery->note],
        );
        $this->assertNull($delivery->patient_address_id);
        $this->assertSame('packed', $delivery->order->status->value);
        $this->assertDatabaseHas('order_events', ['order_id' => $delivery->order_id, 'event' => 'delivery_rescheduled']);

        [$old, $new] = $delivery->assignments()->get()->all();
        $this->assertSame(['rescheduled', $this->sam->id], [$old->end_kind->value, $old->rider_id]);
        $this->assertSame([null, $leila->id], [$new->ended_at, $new->rider_id]);

        // The attempt keeps what it was.
        $this->browser->get(self::FAILURES."/{$failure->id}")
            ->assertJsonPath('data.failure.status', 'rescheduled')
            ->assertJsonPath('data.failure.rider.full_name', 'Sam Carter')
            ->assertJsonPath('data.failure.delivery_date', '2026-12-28')
            ->assertJsonPath('data.failure.slot', ['from' => '09:00', 'to' => '13:00'])
            ->assertJsonPath('data.failure.address', '1 Test Street, Manchester')
            ->assertJsonPath('data.failure.rescheduled.by', $this->user->full_name)
            ->assertJsonPath('data.failure.delivery.status', 'rider_assigned')
            ->assertJsonPath('data.failure.delivery.address', '7 Right Road, Manchester')
            ->assertJsonPath('data.failure.delivery.rider.full_name', 'Leila Hassan');
        $this->assertSame('1 Test Street, Manchester', $this->address->refresh()->address);
    }

    public function test_the_same_rider_gets_a_new_assignment(): void
    {
        $failure = $this->failedDelivery();

        $this->rescheduling($failure, $this->sam)->assertOk();

        $this->assertSame(2, $failure->delivery->assignments()->count());
        $this->assertNotSame($failure->assignment_id, $failure->refresh()->new_assignment_id);
    }

    public function test_every_missing_field_is_named_at_once(): void
    {
        $failure = $this->failedDelivery();

        $this->browser->post(self::FAILURES."/{$failure->id}/reschedule", ['version' => 1])->assertUnprocessable()->assertJsonPath('errors', [
            'delivery_date' => ['Choose the new date.'],
            'slot_from' => ['Choose the start time.'],
            'slot_to' => ['Choose the end time.'],
            'rider_id' => ['Choose one available rider.'],
            'address' => ['Enter the delivery address.'],
            'postcode' => ['Enter a valid UK postcode.'],
        ]);
    }

    public function test_wrong_dates_and_times_are_refused(): void
    {
        $failure = $this->failedDelivery();

        foreach ([
            'delivery_date' => [['delivery_date' => '2026-12-21'], ['delivery_date' => '2027-03-01'], ['delivery_date' => '2026-02-31'], ['delivery_date' => ['x']]],
            'slot_to' => [['slot_to' => '14:00'], ['slot_to' => '18:15'], ['delivery_date' => '2026-12-22', 'slot_from' => '08:00', 'slot_to' => '11:00']],
            'note' => [['note' => '999 000 0018']],
        ] as $field => $cases) {
            foreach ($cases as $changes) {
                $this->rescheduling($failure, $this->sam, $changes)->assertUnprocessable()->assertJsonStructure(['errors' => [$field]]);
            }
        }
        $this->assertSame('failed', $failure->delivery->refresh()->status->value);
    }

    public function test_only_an_active_and_available_rider_can_be_chosen(): void
    {
        $failure = $this->failedDelivery();
        $away = $this->newRider('Away Rider');
        $away->riderProfile->forceFill(['is_available' => false])->save();
        $unknown = (new User)->forceFill(['id' => '11111111-1111-4111-8111-111111111111']);

        foreach ([$away, User::factory()->rider()->inactive()->create(), $this->user, $unknown] as $rider) {
            $this->rescheduling($failure, $rider)->assertUnprocessable()
                ->assertJsonPath('errors', ['rider_id' => ['This rider is not available. Choose another one.']]);
        }
        $this->assertSame(1, $failure->delivery->assignments()->count());
    }

    public function test_it_is_rescheduled_once(): void
    {
        $failure = $this->failedDelivery();
        $version = $failure->delivery->version;
        $this->rescheduling($failure, $this->sam)->assertOk();

        $this->rescheduling($failure, $this->sam, ['version' => $version])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->rescheduling($failure, $this->sam)->assertConflict()->assertJsonPath('message', 'This failed delivery is already rescheduled.');
        $this->startingReturn($failure)->assertConflict();
        $this->assertSame(2, $failure->delivery->assignments()->count());
    }

    public function test_it_can_fail_again(): void
    {
        $first = $this->failedDelivery();
        $this->rescheduling($first, $this->newRider())->assertOk();
        $delivery = $this->pickUp($first->delivery()->firstOrFail());
        $second = $this->recording($delivery)->assertCreated()->json('data.failure.id');

        $this->rescheduling($first, $this->sam)->assertConflict();

        $rows = $this->browser->post(self::FAILURES.'/search')->json('data.failures');
        $this->assertSame([$second, $first->id], array_column($rows, 'id'));
        $this->assertSame(['needs_review', 'rescheduled'], array_column($rows, 'status'));
        $this->assertSame(['Leila Hassan', 'Sam Carter'], array_column(array_column($rows, 'rider'), 'full_name'));
        $this->browser->get(self::FAILURES."/{$second}")
            ->assertJsonPath('data.failure.status', 'needs_review')
            ->assertJsonPath('data.failure.other_attempts.0.id', $first->id);
    }

    public function test_a_package_that_is_on_its_way_back_must_arrive_first(): void
    {
        $failure = $this->failedDelivery();
        $return = $this->startedReturn($failure);

        $this->rescheduling($failure, $this->sam)->assertConflict()
            ->assertJsonPath('message', 'The package is on its way back to the pharmacy. Confirm the return first.');

        $this->confirming($return)->assertOk();
        $this->rescheduling($failure, $this->sam)->assertOk();

        $this->assertNotNull($return->refresh()->confirmed_at);
        $this->assertSame('packed', $failure->delivery->order->status->value);
    }

    /** @return array<string, array{string, int}> */
    public static function editedDates(): array
    {
        return ['normal' => ['normal', 1], 'same day' => ['same_day', 1]];
    }

    #[DataProvider('editedDates')]
    public function test_a_later_date_stays_after_the_rider_cancels(string $type, int $events): void
    {
        $delivery = $this->outForDelivery(changes: ['delivery_type' => $type]);
        $this->recording($delivery)->assertCreated();
        $this->rescheduling($delivery->failures()->sole(), $this->sam)->assertOk();
        $this->assertSame([$type, '2026-12-23'], [$delivery->refresh()->delivery_type->value, $delivery->delivery_date]);

        $delivery = $this->riderCancels($delivery, $this->sam);
        $this->editing($delivery, ['note' => 'New note'])->assertOk();

        $this->assertSame(['2026-12-23', 'New note'], [$delivery->refresh()->delivery_date, $delivery->note]);
        $this->assertSame($events, $delivery->events()->where('event', 'edited')->count());
    }

    public function test_the_date_of_a_rescheduled_same_day_delivery_can_change(): void
    {
        $delivery = $this->outForDelivery(changes: ['delivery_type' => 'same_day']);
        $this->recording($delivery)->assertCreated();
        $this->rescheduling($delivery->failures()->sole(), $this->sam)->assertOk();

        $this->browser->post(self::SCHEDULE."/deliveries/{$delivery->id}/change-date", ['version' => $delivery->refresh()->version, 'delivery_date' => '2026-12-24'])
            ->assertOk();
        $this->assertSame('2026-12-24', $delivery->refresh()->delivery_date);
    }

    public function test_a_failed_order_does_not_get_a_second_request(): void
    {
        $failure = $this->failedDelivery();
        $order = $failure->delivery->order;

        $this->browser->get(self::DELIVERIES."/form/{$this->patient->id}")->assertOk()->assertJsonCount(0, 'data.form.orders');
        $this->send($this->deliveryForm($order))->assertUnprocessable()
            ->assertJsonPath('errors.order_id.0', 'This order has a failed delivery: DR-1001. Reschedule that one.');
    }

    public function test_a_rider_with_a_package_stays_active(): void
    {
        $failure = $this->failedDelivery();
        $deactivate = fn () => $this->browser->post(self::RIDERS."/{$this->sam->id}/deactivate", ['version' => 1]);

        $deactivate()->assertConflict()->assertJsonPath('message', '1 package of a failed delivery is still with this rider. Reschedule it or confirm its return first.');
        $return = $this->startedReturn($failure);
        $deactivate()->assertConflict();
        $this->confirming($return)->assertOk();
        $deactivate()->assertOk();

        $this->assertSame(UserStatus::Inactive, $this->sam->refresh()->status);
    }
}
