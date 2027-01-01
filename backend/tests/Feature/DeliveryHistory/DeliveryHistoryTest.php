<?php

namespace Tests\Feature\DeliveryHistory;

use App\Domains\Deliveries\Enums\DeliveryEventType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Models\DeliveryRequestEvent;
use App\Domains\Deliveries\Repositories\DeliveryEventRepository;
use App\Domains\Returns\Services\ReturnService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\FailedDeliveries\FailuresTestCase;

class DeliveryHistoryTest extends FailuresTestCase
{
    /** @param array<string, mixed> $filters */
    private function codes(array $filters = []): array
    {
        return array_column($this->browser->post(self::HISTORY.'/search', ['days' => null, ...$filters])->assertOk()->json('data.deliveries'), 'request_code');
    }

    /** @return list<array<string, mixed>> */
    private function history(DeliveryRequest $delivery): array
    {
        return $this->browser->get(self::HISTORY."/{$delivery->id}")->assertOk()->json('data.delivery.history');
    }

    /** As the rider app will do it. */
    private function deliver(DeliveryRequest $delivery, User $rider, string $status = 'delivered'): void
    {
        $this->moveTo($delivery, $status, ['status_changed_at' => now()]);
        DB::transaction(fn () => app(DeliveryEventRepository::class)->record($delivery, DeliveryEventType::from($status), $rider));
    }

    public function test_every_step_has_its_person(): void
    {
        $leila = $this->newRider();
        $order = $this->dispensingOrder();
        $this->checkAll($order);
        $this->act($order, 'finish-dispensing')->assertOk();
        $this->browser->post('/api/v1/packages', [
            'order_id' => $order->id, 'item_ids' => $order->items->modelKeys(), 'barcode' => '5012345678900',
        ])->assertCreated();
        $delivery = $this->newDelivery($order);
        $this->editing($delivery, ['note' => 'Other note'])->assertOk();
        $this->assigning([$delivery->refresh()], $this->sam)->assertCreated();
        $this->pickUp($delivery->refresh());
        $this->travel(20)->minutes();
        // Recorded at 11:35, but made at 11:20.
        $this->recording($delivery, ['attempt_time' => '11:20'])->assertCreated();
        $this->rescheduling($delivery->failures()->sole(), $leila)->assertOk();
        $this->travelTo('2026-12-23 14:30:00');
        $this->pickUp($delivery->refresh());
        $this->deliver($delivery, $leila, 'delivered_to_neighbour');
        $this->browser->login($this->user->email)->assertOk();

        $staff = $this->user->full_name;
        $lines = $this->history($delivery);
        $this->assertSame([
            ['received', $staff], ['packed', $staff], ['scheduled', $staff], ['rider_assigned', 'Sam Carter'], ['out_for_delivery', 'Sam Carter'],
            ['failed', 'Sam Carter'], ['rescheduled', $staff], ['out_for_delivery', 'Leila Hassan'], ['delivered_to_neighbour', 'Leila Hassan'],
        ], array_map(fn (array $line) => [$line['kind'], $line['person']], $lines));
        $this->assertSame([
            'kind' => 'failed', 'at' => '2026-12-22T11:20:00+00:00', 'person' => 'Sam Carter', 'reason' => 'no_one_home',
            'comment' => 'Rang the side door twice', 'recorded_by' => $staff,
        ], $lines[5]);
        $this->assertSame(['2026-12-23', 'Leila Hassan'], [$lines[6]['for_date'], $lines[6]['new_rider']]);
        $this->browser->get(self::HISTORY."/{$delivery->id}")
            ->assertJsonPath('data.delivery.first_attempt_on', '2026-12-22')
            ->assertJsonPath('data.delivery.rider.full_name', 'Leila Hassan')
            ->assertJsonPath('data.delivery.medicines', ['Amlodipine 5 mg']);
    }

    public function test_changes_before_pickup_and_a_return_are_shown(): void
    {
        $leila = $this->newRider();
        $delivery = $this->assignedDelivery($this->sam);
        $this->reassigning($delivery, $leila)->assertOk();
        $this->riderCancels($delivery->refresh(), $leila);
        $this->assigning([$delivery], $this->sam)->assertCreated();
        $this->browser->post(self::SCHEDULE."/deliveries/{$delivery->id}/change-date", ['version' => $delivery->refresh()->version, 'delivery_date' => '2026-12-30'])->assertOk();
        $this->assigning([$delivery->refresh()], $this->sam)->assertCreated();
        $this->recording($this->pickUp($delivery->refresh()))->assertCreated();
        $return = $this->startedReturn($delivery->failures()->sole());
        app(ReturnService::class)->broughtBack($return->id, 'Not opened', $this->sam);
        $this->confirming($return, ['comment' => 'Checked'])->assertOk();

        $lines = collect($this->history($delivery))->keyBy('kind');
        $this->assertSame(
            ['scheduled', 'rider_assigned', 'reassigned', 'rider_cancelled', 'unassigned', 'out_for_delivery', 'failed', 'return_started', 'brought_back', 'returned'],
            $lines->keys()->reject('received')->values()->all(),
        );
        $this->assertSame('Sam Carter', $this->history($delivery)[2]['person']);
        $this->assertSame('Leila Hassan', $lines['reassigned']['person']);
        $this->assertSame(['Leila Hassan', 'Vehicle problem'], [$lines['rider_cancelled']['person'], $lines['rider_cancelled']['comment']]);
        $this->assertSame('2026-12-30', $lines['unassigned']['for_date']);
        $this->assertSame(['Not opened', 'Checked'], [$lines['brought_back']['comment'], $lines['returned']['comment']]);
    }

    public function test_every_kind_of_event_is_known(): void
    {
        $delivery = $this->newDelivery();
        foreach (DeliveryEventType::cases() as $event) {
            (new DeliveryRequestEvent)->forceFill([
                'delivery_request_id' => $delivery->id, 'event' => $event, 'done_by' => $this->user->id, 'details' => ['delivery_date' => ['2026-12-28', '2026-12-29']],
            ])->save();
        }

        $kinds = array_column($this->history($delivery), 'kind');
        // Without edited, listed and unlisted. "Created" is there twice, and the order was received.
        $this->assertCount(count(DeliveryEventType::cases()) - 3 + 2, $kinds);
    }

    public function test_search_and_filters(): void
    {
        $leila = $this->newRider();
        $first = $this->outForDelivery();
        $this->recording($first)->assertCreated();
        $this->rescheduling($first->failures()->sole(), $leila)->assertOk();
        $this->deliver($first, $leila, 'delivered_to_neighbour');
        $this->newDelivery(changes: ['delivery_type' => 'same_day']);

        $this->assertSame(['DR-1001', 'DR-1002'], $this->codes());
        // The first one is for tomorrow.
        $this->browser->post(self::HISTORY.'/search')->assertJsonCount(1, 'data.deliveries')->assertJsonPath('data.deliveries.0.request_code', 'DR-1002')
            ->assertJsonPath('data.meta.total', 1);
        foreach ([['status' => 'delivered'], ['rider_id' => $this->sam->id], ['rider_id' => $leila->id], ['type' => 'normal'], ['search' => 'dr-1001'], ['search' => $first->order->order_code]] as $filters) {
            $this->assertSame(['DR-1001'], $this->codes($filters));
        }
        $this->assertCount(2, $this->codes(['search' => 'ann exam']));
        foreach ([['status' => 'failed'], ['search' => '%'], ['search' => '_'], ['rider_id' => $this->user->id]] as $filters) {
            $this->assertSame([], $this->codes($filters));
        }
        foreach ([['search' => str_repeat('a', 121)], ['search' => ['x']], ['status' => 'lost'], ['type' => ['x']], ['rider_id' => 'x'], ['days' => 2]] as $wrong) {
            $this->browser->post(self::HISTORY.'/search', $wrong)->assertUnprocessable();
        }
    }

    public function test_more_rows_need_no_more_queries(): void
    {
        $this->assignedDelivery($this->sam);
        $one = $this->queriesOf(fn () => $this->codes());
        $this->assignedDelivery($this->newRider());
        $this->assignedDelivery($this->sam);

        $this->assertSame($one, $this->queriesOf(fn () => $this->codes()));
    }

    public function test_the_answers_have_no_private_details(): void
    {
        $delivery = $this->outForDelivery(changes: ['neighbour_name' => 'Nora Neighbour', 'neighbour_door' => '14']);
        $this->deliver($delivery, $this->sam, 'delivered_to_neighbour');
        $this->assertSame('14', collect($this->history($delivery))->last()['door']);
        DB::table('user_type_permissions')->where(['user_type' => 'pharmacy_staff', 'permission_code' => 'orders.view'])->delete();

        $hidden = ['1 Test Street', 'M1 1AE', $this->patient->mobile, 'Nora', 'medicines'];
        $this->assertHasNoPrivateDetails($this->browser->post(self::HISTORY.'/search', ['days' => null]), ...$hidden);
        $this->assertHasNoPrivateDetails($this->browser->get(self::HISTORY."/{$delivery->id}"), ...$hidden);
    }

    public function test_who_can_use_it_and_nobody_can_change_it(): void
    {
        $url = self::HISTORY.'/'.$this->newDelivery()->id;

        $this->browser->post($url)->assertMethodNotAllowed();
        $this->browser->patch($url)->assertMethodNotAllowed();
        $this->browser->delete($url)->assertMethodNotAllowed();
        $this->browser->get(self::HISTORY.'/11111111-1111-4111-8111-111111111111')->assertNotFound();
        $this->assertRoutesAreProtected('DeliveryHistory', ['deliveries.view' => [['post', self::HISTORY.'/search'], ['get', $url]]]);
    }
}
