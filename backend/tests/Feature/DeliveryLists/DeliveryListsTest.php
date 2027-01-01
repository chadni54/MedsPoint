<?php

namespace Tests\Feature\DeliveryLists;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\DeliveryLists\Models\DeliveryList;
use App\Domains\Packages\Models\Package;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Schedule\ScheduleTestCase;

class DeliveryListsTest extends ScheduleTestCase
{
    /**
     * @param  list<DeliveryRequest>  $deliveries
     * @param  array<string, mixed>  $changes
     */
    private function creating(array $deliveries, array $changes = []): TestResponse
    {
        return $this->browser->post(self::LISTS, [
            'delivery_type' => 'normal', 'delivery_date' => '2026-12-28', 'delivery_ids' => array_column($deliveries, 'id'), ...$changes,
        ]);
    }

    /** @param list<DeliveryRequest> $deliveries */
    private function newList(array $deliveries): DeliveryList
    {
        return DeliveryList::query()->findOrFail($this->creating($deliveries)->assertCreated()->json('data.list.id'));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    private function listsFound(array $filters = []): array
    {
        return $this->browser->post(self::LISTS.'/search', $filters)->assertOk()->json('data.lists.*.list_code');
    }

    public function test_a_list_is_created(): void
    {
        $deliveries = [$this->newDelivery(), $this->newDelivery()];

        $this->creating($deliveries, ['list_code' => 'DL-1', 'status' => 'delivered', 'rider_id' => $this->user->id, 'created_by' => Str::uuid()->toString()])
            ->assertCreated()
            ->assertJsonPath('message', 'Delivery list DL-101 created')
            ->assertJsonPath('data.list.list_code', 'DL-101');

        $list = DeliveryList::query()->sole();
        $this->assertSame($this->user->id, $list->created_by);

        foreach ($deliveries as $delivery) {
            $delivery->refresh();
            $this->assertSame([$list->id, 'scheduled', 1], [$delivery->delivery_list_id, $delivery->status->value, $delivery->version]);
            $this->assertSame('listed', $delivery->events->last()->event->value);
        }
        $this->assertDatabaseHas('delivery_list_events', ['delivery_list_id' => $list->id, 'event' => 'created', 'done_by' => $this->user->id]);
    }

    public function test_wrong_input_saves_nothing(): void
    {
        $delivery = $this->newDelivery();

        $this->browser->post(self::LISTS)->assertUnprocessable()->assertJsonPath('errors', [
            'delivery_type' => ['Select the delivery type.'],
            'delivery_date' => ['Enter a delivery date.'],
            'delivery_ids' => ['Choose at least one delivery request.'],
        ]);
        $this->creating([$delivery, $delivery])->assertUnprocessable();
        $this->creating([], ['delivery_ids' => 'all'])->assertUnprocessable();
        $this->creating([], ['delivery_ids' => [['x']]])->assertUnprocessable();
        $this->creating([], ['delivery_ids' => array_map(fn () => Str::uuid()->toString(), range(1, 51))])
            ->assertUnprocessable()->assertJsonPath('errors.delivery_ids.0', 'A list can have 50 deliveries.');
        $this->creating([], ['delivery_ids' => [Str::uuid()->toString()]])
            ->assertUnprocessable()->assertJsonPath('errors.delivery_ids.0', 'Choose again.');
        $this->creating([$delivery], ['delivery_date' => '2026-12-21'])->assertUnprocessable()->assertJsonValidationErrors('delivery_date');
        $this->assertSame(0, DeliveryList::query()->count());

        // And no gap in the numbers.
        $this->assertSame('DL-101', $this->newList([$delivery])->list_code);
    }

    public function test_only_free_requests_of_the_type_and_date_can_be_chosen(): void
    {
        $good = $this->newDelivery();
        $cancelled = $this->newDelivery();
        $this->cancelling($cancelled)->assertOk();
        $listed = $this->newDelivery();
        $this->newList([$listed]);
        $unpacked = $this->newDelivery();
        Package::query()->where('order_id', $unpacked->order_id)->toBase()->delete();
        $wrong = [
            $this->newDelivery(changes: ['delivery_date' => '2026-12-29']),
            $this->newDelivery(changes: ['delivery_type' => 'same_day']),
            $this->assignedDelivery($this->newRider()),
            $cancelled, $listed, $unpacked,
        ];

        foreach ($wrong as $delivery) {
            $this->creating([$good, $delivery])->assertUnprocessable()
                ->assertJsonPath('errors.delivery_ids.0', "{$delivery->request_code} can no longer be added. Choose again.");
        }
        $this->assertNull($good->refresh()->delivery_list_id);

        $this->browser->get(self::LISTS.'/choices?type=normal&date=2026-12-28')->assertOk()
            ->assertJsonCount(1, 'data.deliveries')
            ->assertJsonPath('data.deliveries.0.id', $good->id)
            ->assertJsonPath('data.deliveries.0.address', '1 Test Street, Manchester')
            ->assertJsonPath('data.deliveries.0.package_code', $good->package->package_code)
            ->assertJsonPath('data.has_more', false);
        $this->browser->get(self::LISTS.'/choices?type=same_day')->assertOk()->assertJsonCount(1, 'data.deliveries')
            ->assertJsonPath('data.date', '2026-12-22');
        $this->browser->get(self::LISTS.'/choices?type=normal')->assertUnprocessable();
        $this->browser->get(self::LISTS.'/choices')->assertUnprocessable();
    }

    public function test_a_same_day_list_is_for_today_in_the_uk(): void
    {
        // 00:30 on 2 July in the UK.
        $this->travelTo('2027-07-01 23:30:00');
        [, $this->browser] = $this->signIn('dispatcher');
        $delivery = $this->newDelivery(changes: ['delivery_type' => 'same_day']);

        $this->creating([$delivery], ['delivery_type' => 'same_day', 'delivery_date' => '2027-07-09'])->assertCreated();

        $this->assertSame('2027-07-02', DeliveryList::query()->sole()->delivery_date);
    }

    public function test_deliveries_are_added_and_removed(): void
    {
        [$first, $second, $third] = [$this->newDelivery(), $this->newDelivery(), $this->newDelivery()];
        $list = $this->newList([$first]);
        $other = $this->newList([$third]);
        $url = self::LISTS."/{$list->id}/deliveries";

        $this->browser->post($url, ['delivery_ids' => [$third->id]])->assertUnprocessable();
        $this->browser->delete("{$url}/{$first->id}")->assertConflict()->assertJsonPath('code', 'LAST_DELIVERY');
        $this->assertSame($list->id, $first->refresh()->delivery_list_id);
        $this->browser->post($url, ['delivery_ids' => [$second->id]])->assertOk()->assertJsonPath('message', '1 delivery added to DL-101');

        // Not through another list.
        $this->browser->delete(self::LISTS."/{$other->id}/deliveries/{$first->id}")->assertNotFound();
        $this->assigning([$first], $this->newRider())->assertCreated();
        $this->browser->delete("{$url}/{$first->id}")->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->browser->delete("{$url}/{$second->id}")->assertOk()->assertJsonPath('message', 'DR-1002 removed from DL-101');

        $this->assertSame([null, 'scheduled'], [$second->refresh()->delivery_list_id, $second->status->value]);
        $this->assertSame('unlisted', $second->events->last()->event->value);
    }

    public function test_a_list_stays_within_the_limit(): void
    {
        config(['delivery_lists.deliveries.max_in_list' => 2]);
        $list = $this->newList([$this->newDelivery(), $this->newDelivery()]);

        $this->browser->post(self::LISTS."/{$list->id}/deliveries", ['delivery_ids' => [$this->newDelivery()->id]])
            ->assertUnprocessable()->assertJsonPath('errors.delivery_ids.0', 'A list can have 2 deliveries.');
    }

    public function test_a_request_that_is_cancelled_or_moved_leaves_its_list(): void
    {
        [$first, $second, $third] = [$this->newDelivery(), $this->newDelivery(), $this->newDelivery()];
        $list = $this->newList([$first, $second, $third]);

        $this->editing($first, ['note' => 'Only the note'])->assertOk();
        $this->assertSame($list->id, $first->refresh()->delivery_list_id);
        $this->editing($first, ['delivery_date' => '2026-12-30'])->assertOk();
        $this->editing($second, ['delivery_type' => 'same_day'])->assertOk();
        $this->assertSame([null, null], [$first->refresh()->delivery_list_id, $second->refresh()->delivery_list_id]);
        $this->browser->post(self::LISTS.'/search')->assertJsonPath('data.lists.0.delivery_count', 1);

        // Then the list is closed, but its page still opens.
        $this->cancelling($third)->assertOk();
        $this->assertSame([], $this->listsFound());
        $this->browser->get(self::LISTS."/{$list->id}")->assertOk()
            ->assertJsonPath('data.list.status', null)->assertJsonPath('data.list.delivery_count', 0);
    }

    public function test_the_status_and_the_filter_agree_for_every_mix(): void
    {
        $mixes = [
            'delivered' => [['delivered', 'delivered_to_neighbour'], ['failed', 'delivered'], ['returned']],
            'rider_assigned' => [['rider_assigned', 'delivered'], ['rider_assigned', 'failed']],
            'scheduled' => [['scheduled', 'rider_assigned', 'delivered'], ['scheduled']],
            'out_for_delivery' => [['out_for_delivery', 'scheduled', 'rider_assigned', 'delivered', 'failed']],
        ];
        $expected = [];

        foreach ($mixes as $status => $lists) {
            foreach ($lists as $mix) {
                $deliveries = array_map(fn () => $this->newDelivery(), $mix);
                $expected[$status][] = $this->newList($deliveries)->list_code;
                array_map($this->moveTo(...), $deliveries, $mix);
            }
        }

        foreach ($expected as $status => $codes) {
            $this->assertSame(array_reverse($codes), $this->listsFound(['status' => $status]), $status);
        }
        foreach ($this->browser->post(self::LISTS.'/search')->json('data.lists') as $row) {
            $this->assertContains($row['list_code'], $expected[$row['status']]);
        }
        $this->browser->post(self::LISTS.'/search', ['search' => 'DL-102'])->assertJsonPath('data.lists.0.failed_count', 1);
    }

    public function test_the_list_page_and_its_filters(): void
    {
        $leila = $this->newRider();
        $sam = $this->newRider('Sam Carter');
        [$first, $second, $third] = [$this->newDelivery(), $this->newDelivery(), $this->newDelivery()];
        $this->newList([$first, $second]);
        $this->newList([$third]);
        $this->assigning([$first], $leila)->assertCreated();
        $this->assigning([$second], $sam, ['slot_from' => '14:00', 'slot_to' => '16:00'])->assertCreated();

        $this->browser->post(self::LISTS.'/search', ['search' => 'dl-101'])->assertOk()
            ->assertJsonPath('data.counts', ['all' => 2, 'normal' => 2, 'same_day' => 0])
            ->assertJsonPath('data.riders.*.full_name', ['Leila Hassan', 'Sam Carter'])
            ->assertJsonPath('data.lists.0.riders.*.full_name', ['Leila Hassan', 'Sam Carter'])
            ->assertJsonPath('data.lists.0.riders.0.delivery_count', 1)
            ->assertJsonPath('data.lists.0.slots', [['from' => '09:00', 'to' => '13:00'], ['from' => '14:00', 'to' => '16:00']])
            ->assertJsonPath('data.lists.0.status', 'rider_assigned');

        foreach ([['rider_id' => $leila->id], ['rider_id' => $sam->id], ['search' => 'sam c'], ['search' => 'DR-1002'], ['status' => 'rider_assigned']] as $filters) {
            $this->assertSame(['DL-101'], $this->listsFound($filters), json_encode($filters));
        }
        $this->assertSame(['DL-102', 'DL-101'], $this->listsFound(['date' => '2026-12-28', 'tab' => 'normal']));
        foreach ([['date' => '2026-12-29'], ['tab' => 'same_day'], ['search' => '%'], ['rider_id' => $this->user->id]] as $filters) {
            $this->assertSame([], $this->listsFound($filters));
        }
        $this->browser->post(self::LISTS.'/search', ['status' => 'cancelled', 'rider_id' => 'x', 'date' => '9999-99-99'])
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'rider_id', 'date']);
    }

    public function test_one_list(): void
    {
        $rider = $this->newRider();
        $delivery = $this->newDelivery();
        $list = $this->newList([$delivery]);
        $this->assigning([$delivery], $rider)->assertCreated();

        $this->browser->get(self::LISTS."/{$list->id}")->assertOk()
            ->assertJsonPath('data.list.created_by', $this->user->full_name)
            ->assertJsonPath('data.list.assigned_by', $this->user->full_name)
            ->assertJsonPath('data.list.assigned_at', '2026-12-22T11:15:00+00:00')
            ->assertJsonPath('data.list.deliveries.0.rider.rider_code', 'RD-1001')
            ->assertJsonPath('data.list.deliveries.0.postcode', 'M1 1AE');
        $this->browser->get(self::DELIVERIES."/{$delivery->id}")->assertJsonPath('data.delivery.delivery_list', ['id' => $list->id, 'list_code' => 'DL-101']);

        // The rider cancels: it stays in the list, which needs a rider again.
        $this->riderCancels($delivery->refresh(), $rider);
        $this->browser->get(self::LISTS."/{$list->id}")->assertJsonPath('data.list.status', 'scheduled')->assertJsonPath('data.list.riders', []);
    }

    public function test_codes_are_sorted_as_numbers(): void
    {
        DB::table('number_sequences')->where('name', 'delivery_lists')->update(['last_number' => 998]);
        $this->newList([$this->newDelivery()]);
        $this->newList([$this->newDelivery()]);

        $this->assertSame(['DL-1000', 'DL-999'], $this->listsFound());
    }

    public function test_more_rows_need_no_more_queries(): void
    {
        $rider = $this->newRider();
        $add = function () use ($rider): DeliveryList {
            $deliveries = [$this->newDelivery(), $this->newDelivery()];
            $list = $this->newList($deliveries);
            $this->assigning($deliveries, $rider)->assertCreated();

            return $list;
        };
        $list = $add();
        $load = fn () => $this->listsFound();
        $before = $this->queriesOf($load);
        $add();
        $this->assertSame($before, $this->queriesOf($load));

        $open = fn () => $this->browser->get(self::LISTS."/{$list->id}")->assertOk();
        $before = $this->queriesOf($open);
        $this->browser->post(self::LISTS."/{$list->id}/deliveries", ['delivery_ids' => [$this->newDelivery()->id]])->assertOk();
        $this->assertSame($before, $this->queriesOf($open));
    }

    public function test_every_route_checks_its_permission(): void
    {
        $delivery = $this->newDelivery();
        $url = self::LISTS.'/'.$this->newList([$delivery])->id;

        $this->assertRoutesAreProtected('DeliveryLists', [
            'deliveries.view' => [['post', self::LISTS.'/search'], ['get', $url]],
            'deliveries.assign' => [
                ['get', self::LISTS.'/choices'], ['post', self::LISTS], ['post', "{$url}/deliveries"], ['delete', "{$url}/deliveries/{$delivery->id}"],
            ],
        ]);
    }

    public function test_no_medicine_nhs_number_or_contact_number(): void
    {
        $delivery = $this->newDelivery();
        $list = $this->newList([$delivery]);
        $this->assigning([$delivery], $this->newRider())->assertCreated();
        $this->newDelivery();

        $answers = [
            $this->browser->post(self::LISTS.'/search'),
            $this->browser->get(self::LISTS."/{$list->id}"),
            $this->browser->get(self::LISTS.'/choices?type=normal&date=2026-12-28'),
        ];

        foreach ($answers as $answer) {
            foreach (['Amlodipine', '0018', 'nhs', '7700900', 'pin_hash'] as $secret) {
                $this->assertStringNotContainsString($secret, $answer->assertOk()->getContent());
            }
        }
    }
}
