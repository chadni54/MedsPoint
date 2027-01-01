<?php

namespace Tests\Feature\Deliveries;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use Illuminate\Support\Facades\DB;

class DeliveryListTest extends DeliveriesTestCase
{
    public function test_the_list_has_the_fields_of_the_page(): void
    {
        $delivery = $this->newDelivery();

        $this->browser->post(self::DELIVERIES.'/search')->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.deliveries.0', [
                'id' => $delivery->id,
                'request_code' => 'DR-1001',
                'patient' => ['id' => $this->patient->id, 'patient_code' => $this->patient->patient_code, 'full_name' => 'Ann Example'],
                'order' => ['id' => $delivery->order_id, 'order_code' => $delivery->order->order_code],
                'delivery_type' => 'normal',
                'delivery_date' => '2026-12-28',
                'has_passed' => false,
                'status' => 'scheduled',
                'status_changed_at' => '2026-12-22T11:15:00+00:00',
                'version' => 1,
                'delivery_list' => null,
                'slot' => null,
                'rider' => null,
                'assigned_at' => null,
                'rider_cancelled' => null,
                'note' => 'Ring the side door',
                'created_at' => '2026-12-22T11:15:00+00:00',
                'updated_at' => '2026-12-22T11:15:00+00:00',
            ]);
    }

    public function test_the_newest_request_comes_first(): void
    {
        $this->newDelivery(changes: ['delivery_date' => '2026-12-30']);
        $this->cancelling($this->newDelivery(changes: ['delivery_date' => '2026-12-22']))->assertOk();
        $this->newDelivery(changes: ['delivery_date' => '2026-12-23']);

        $this->assertSame(['DR-1003', 'DR-1002', 'DR-1001'], $this->found());
        $this->assertSame(['DR-1003', 'DR-1002', 'DR-1001'], $this->found(['patient_id' => $this->patient->id]));
        $this->assertSame(['DR-1003', 'DR-1001'], $this->found(['only_open' => true]));
    }

    public function test_the_tabs_and_their_counts(): void
    {
        foreach (DeliveryStatus::cases() as $status) {
            $this->moveTo($this->newDelivery(), $status->value, ['cancel_reason' => $status === DeliveryStatus::Cancelled ? 'Test' : null]);
        }
        $counts = ['all' => 8, 'scheduled' => 1, 'rider_assigned' => 1, 'out_for_delivery' => 1, 'delivered' => 2, 'failed' => 2];

        // The open tab, the search and the status do not change the numbers.
        foreach ([[], ['tab' => 'failed'], ['search' => 'nobody'], ['status' => 'cancelled']] as $filters) {
            $this->browser->post(self::DELIVERIES.'/search', $filters)->assertOk()->assertJsonPath('data.counts', $counts);
        }
        $this->browser->post(self::DELIVERIES.'/search', ['type' => 'same_day'])->assertJsonPath('data.counts.all', 0);

        // Delivered and delivered to a neighbour, failed and returned.
        $this->assertSame(['DR-1005', 'DR-1004'], $this->found(['tab' => 'delivered']));
        $this->assertSame(['DR-1007', 'DR-1006'], $this->found(['tab' => 'failed']));
        $this->assertSame(['DR-1008'], $this->found(['status' => 'cancelled']));
        $this->browser->post(self::DELIVERIES.'/search', ['tab' => 'cancelled'])->assertUnprocessable();
    }

    public function test_codes_are_sorted_as_numbers(): void
    {
        DB::table('number_sequences')->where('name', 'delivery_requests')->update(['last_number' => 9998]);
        $this->newDelivery();
        $this->newDelivery();

        $this->assertSame(['DR-10000', 'DR-9999'], $this->found());
    }

    public function test_an_open_request_whose_date_has_passed_is_marked(): void
    {
        $this->newDelivery(changes: ['delivery_date' => '2026-12-23']);
        $this->cancelling($this->newDelivery(changes: ['delivery_date' => '2026-12-23']))->assertOk();
        $this->travelTo('2026-12-24 09:00:00');
        [, $this->browser] = $this->signIn('dispatcher');

        $this->browser->post(self::DELIVERIES.'/search')
            ->assertJsonPath('data.deliveries.1.has_passed', true)
            ->assertJsonPath('data.deliveries.1.status', 'scheduled')
            ->assertJsonPath('data.deliveries.0.has_passed', false);
        $this->assertSame(['DR-1001'], $this->found(['period' => 'passed']));
    }

    public function test_the_filters(): void
    {
        foreach (['2026-12-23', '2026-12-28', '2026-12-29'] as $date) {
            $this->newDelivery(changes: ['delivery_date' => $date]);
        }
        $this->newDelivery(changes: ['delivery_type' => 'same_day']);

        $this->assertSame(['DR-1004'], $this->found(['type' => 'same_day']));
        $this->assertSame(['DR-1004'], $this->found(['period' => 'today']));
        $this->assertSame(['DR-1001'], $this->found(['period' => 'tomorrow']));
        $this->assertSame(['DR-1004', 'DR-1002', 'DR-1001'], $this->found(['period' => 'week']));
        $this->assertSame([], $this->found(['status' => 'cancelled']));
        $this->browser->post(self::DELIVERIES.'/search', ['status' => 'lost'])->assertUnprocessable();
    }

    public function test_the_search(): void
    {
        $this->newDelivery();
        $other = $this->newPatient(['full_name' => 'Ben Sample', 'mobile' => '+447700900555']);
        $order = $this->orderIn('packed', ['patient_id' => $other->id]);
        $this->newDelivery($order, ['patient_id' => $other->id]);

        foreach (['dr-1002', $order->order_code, ' ben  SAMPLE', $other->patient_code, '07700 900555', '900555'] as $text) {
            $this->assertSame(['DR-1002'], $this->found(['search' => $text]), $text);
        }
        $this->assertSame([], $this->found(['search' => '%']));
        $this->assertSame([], $this->found(['search' => '()']));
    }

    public function test_more_rows_need_no_more_queries(): void
    {
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->found();

            return count(DB::getQueryLog());
        };

        $this->newDelivery();
        $before = $queries();
        $this->newDelivery();
        $this->newDelivery();

        $this->assertSame($before, $queries());
    }
}
