<?php

namespace Tests\Feature\Schedule;

use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

class AssignTest extends ScheduleTestCase
{
    public function test_several_deliveries_are_assigned_together(): void
    {
        $rider = $this->newRider();
        $deliveries = [$this->newDelivery(), $this->newDelivery(), $this->newDelivery()];

        $this->assigning($deliveries, $rider, ['status' => 'delivered', 'assigned_at' => '2020-01-01', 'assigned_by' => $rider->id])
            ->assertCreated()
            ->assertJsonPath('message', '3 deliveries are assigned to Leila Hassan')
            ->assertJsonCount(3, 'data.deliveries');

        foreach ($deliveries as $delivery) {
            $delivery->refresh();
            $this->assertSame('rider_assigned', $delivery->status->value);
            $this->assertSame(['from' => '09:00', 'to' => '13:00'], $delivery->slot());
            $this->assertSame(2, $delivery->version);
            $this->assertSame('packed', $delivery->order->status->value);
            $this->assertSame('rider_assigned', $delivery->events->last()->event->value);
            $assignment = $delivery->assignment();
            $this->assertSame([$rider->id, $this->user->id], [$assignment->rider_id, $assignment->assigned_by]);
            $this->assertSame('2026-12-22 11:15:00', $assignment->assigned_at->toDateTimeString());
        }
    }

    public function test_one_wrong_delivery_stops_them_all(): void
    {
        $rider = $this->newRider();
        $good = $this->newDelivery();
        $cancelled = $this->newDelivery();
        $this->cancelling($cancelled)->assertOk();
        $edited = $this->newDelivery();
        $this->editing($edited, ['note' => 'New'])->assertOk();
        $taken = $this->assignedDelivery($rider);

        $this->assigning([$good, $cancelled], $rider)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS')
            ->assertJsonPath('message', "{$cancelled->request_code} cannot be assigned. It is now: Cancelled. Nothing is assigned.");
        $this->assigning([$good, $edited], $rider)->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->assigning([$good, $taken], $rider)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->assigning([$good], $rider, ['deliveries' => [$good->only(['id', 'version']), ['id' => Str::uuid()->toString(), 'version' => 1]]])
            ->assertUnprocessable()->assertJsonPath('errors.deliveries.0', 'Choose the deliveries again.');

        $this->assertSame('scheduled', $good->refresh()->status->value);
        $this->assertSame(1, DeliveryAssignment::query()->count());
    }

    public function test_only_an_active_and_available_rider_can_be_chosen(): void
    {
        $delivery = $this->newDelivery();
        $inactive = User::factory()->rider()->inactive()->create();
        $unavailable = $this->newRider();
        $unavailable->riderProfile->forceFill(['is_available' => false])->save();

        foreach ([$inactive->id, $unavailable->id, $this->user->id, Str::uuid()->toString()] as $id) {
            $this->assigning([$delivery], null, ['rider_id' => $id])->assertUnprocessable()
                ->assertJsonPath('errors', ['rider_id' => ['This rider is not available. Choose another one.']]);
        }

        $this->assertSame(0, DeliveryAssignment::query()->count());
    }

    public function test_every_missing_field_is_named_at_once(): void
    {
        $this->browser->post(self::SCHEDULE.'/assignments', ['deliveries' => []])->assertUnprocessable()->assertJsonPath('errors', [
            'deliveries' => ['Choose at least one delivery.'],
            'slot_from' => ['Choose the start time.'],
            'slot_to' => ['Choose the end time.'],
            'rider_id' => ['Choose one available rider.'],
        ]);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function wrongInput(): array
    {
        return [
            'the same time' => [['slot_from' => '13:00'], 'slot_to'],
            'end before start' => [['slot_from' => '13:00', 'slot_to' => '09:00'], 'slot_to'],
            'not a step' => [['slot_from' => '09:10'], 'slot_from'],
            'too early' => [['slot_from' => '07:30'], 'slot_from'],
            'too late' => [['slot_to' => '20:30'], 'slot_to'],
            'a time as a list' => [['slot_from' => ['09:00']], 'slot_from'],
            'text in place of the list' => [['deliveries' => 'all'], 'deliveries'],
            'text in place of a delivery' => [['deliveries' => ['one']], 'deliveries.0'],
            'a list with keys' => [['deliveries' => ['a' => ['id' => 'x', 'version' => 1]]], 'deliveries'],
            'an id that is not one' => [['deliveries' => [['id' => 'x', 'version' => 1]]], 'deliveries.0.id'],
            'no version' => [['deliveries' => [['id' => '0197c0c5-0000-7000-8000-000000000001']]], 'deliveries.0.version'],
            'a rider that is not an id' => [['rider_id' => ['x']], 'rider_id'],
        ];
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('wrongInput')]
    public function test_wrong_input_is_refused(array $changes, string $field): void
    {
        $this->assigning([$this->newDelivery()], $this->newRider(), $changes)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_the_number_of_deliveries_is_limited_and_none_comes_twice(): void
    {
        $rider = $this->newRider();
        $delivery = $this->newDelivery();
        $row = $delivery->only(['id', 'version']);

        $many = array_map(fn () => ['id' => Str::uuid()->toString(), 'version' => 1], range(1, 51));
        $this->assigning([], $rider, ['deliveries' => $many])->assertUnprocessable()->assertJsonPath('errors.deliveries.0', 'Choose 50 deliveries or fewer.');
        $this->assigning([], $rider, ['deliveries' => [$row, [...$row, 'id' => Str::upper($row['id'])]]])->assertUnprocessable();
        $this->assigning([], $rider, ['deliveries' => [[...$row, 'id' => Str::upper($row['id'])]]])->assertSuccessful();
    }

    public function test_the_date_of_the_deliveries_decides(): void
    {
        $rider = $this->newRider();
        $today = $this->newDelivery(changes: ['delivery_type' => 'same_day']);

        $this->assigning([$today, $this->newDelivery()], $rider)
            ->assertUnprocessable()->assertJsonPath('errors.deliveries.0', 'Choose deliveries with the same date.');
        $this->assigning([$today], $rider, ['slot_from' => '08:00', 'slot_to' => '11:00'])
            ->assertUnprocessable()->assertJsonPath('errors.slot_to.0', 'Choose a time slot that has not ended.');
        $this->assigning([$today], $rider, ['slot_from' => '11:00', 'slot_to' => '11:30'])->assertCreated()
            ->assertJsonPath('message', "{$today->request_code} is assigned to Leila Hassan");

        $old = $this->newDelivery(changes: ['delivery_type' => 'same_day']);
        $this->travelTo('2026-12-23 09:00:00');
        [, $this->browser] = $this->signIn('dispatcher');
        $this->assigning([$old], $rider)
            ->assertUnprocessable()->assertJsonPath('errors.deliveries.0', 'The delivery date has passed. Change the date first.');
    }

    public function test_a_slot_is_judged_by_uk_time_in_summer(): void
    {
        $rider = $this->newRider();
        // 12:30 in the UK.
        $this->travelTo('2027-07-01 11:30:00');
        [, $this->browser] = $this->signIn('dispatcher');
        $delivery = $this->newDelivery(changes: ['delivery_type' => 'same_day']);

        $this->assigning([$delivery], $rider, ['slot_from' => '11:00', 'slot_to' => '12:00'])->assertUnprocessable()->assertJsonValidationErrors('slot_to');
        $this->assigning([$delivery], $rider, ['slot_from' => '11:00', 'slot_to' => '13:00'])->assertCreated();
    }

    public function test_a_rider_can_have_several_deliveries_in_one_slot(): void
    {
        $rider = $this->newRider();
        $this->assignedDelivery($rider);
        $this->assignedDelivery($rider);

        $this->assertSame(2, DeliveryAssignment::query()->whereNull('ended_at')->count());
    }

    public function test_the_database_allows_one_current_rider(): void
    {
        $delivery = $this->assignedDelivery($this->newRider());

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('delivery_assignments')->insert([
            'id' => Str::uuid()->toString(), 'delivery_request_id' => $delivery->id, 'rider_id' => $this->newRider('Sam')->id,
            'assigned_at' => now(), 'assigned_by' => $this->user->id,
        ]);
    }

    public function test_an_assigned_request_cannot_be_edited_or_cancelled(): void
    {
        $delivery = $this->assignedDelivery($this->newRider());

        $this->editing($delivery, ['note' => 'New'])->assertConflict();
        $this->cancelling($delivery)->assertConflict()
            ->assertJsonPath('message', 'This is not possible any more. The delivery is now: Rider assigned.');
    }
}
