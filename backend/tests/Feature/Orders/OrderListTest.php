<?php

namespace Tests\Feature\Orders;

use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderListTest extends OrdersTestCase
{
    /** OR-01, OR-02, OR-06, OR-07 */
    public function test_the_counts_add_up_and_each_tab_has_its_order(): void
    {
        foreach (['received', 'received', 'dispensing', 'packed', 'out_for_delivery', 'failed', 'delivered'] as $status) {
            $this->orderIn($status);
        }

        $response = $this->search();
        $this->assertSame(
            ['all' => 7, 'to_dispense' => 2, 'dispensing' => 1, 'packed' => 1, 'in_delivery' => 2, 'delivered' => 1],
            $response->json('data.counts'),
        );
        $response->assertJsonPath('data.orders.0.order_code', 'ORD-1007')
            ->assertJsonPath('data.orders.0.patient.full_name', 'Ann Example')
            ->assertJsonPath('data.orders.0.items', [['label' => 'Amlodipine 5 mg', 'quantity_label' => '30 tablets', 'days_of_supply' => 30]])
            ->assertJsonPath('data.orders.0.source', 'new_from_gp')
            ->assertJsonPath('data.orders.0.entered_at', '2026-12-22T11:15:00+00:00');
        $this->assertSame(['ORD-1001', 'ORD-1002'], $this->codesFound(['tab' => 'to_dispense']));
        $this->assertSame(['ORD-1006', 'ORD-1005'], $this->codesFound(['tab' => 'in_delivery']));
        $this->assertSame(['ORD-1006'], $this->codesFound(['status' => 'failed']));
    }

    public function test_sorts_by_number_not_by_text(): void
    {
        DB::table('number_sequences')->where('name', 'orders')->update(['last_number' => 9998]);
        $this->newOrder();
        $this->newOrder();

        $this->assertSame(['ORD-10000', 'ORD-9999'], $this->codesFound());
    }

    /** OR-04, OR-05, OR-09 */
    public function test_searches_and_filters(): void
    {
        $this->newOrder(['rxweb_order_ref' => 'RX-ORD-7802']);
        $bob = $this->newPatient(['full_name' => 'Bob 100% Test']);
        $this->browser->post(self::URL, $this->repeatForm(['patient_id' => $bob->id, 'items' => [$this->item($this->ramipril)]]))->assertCreated();

        foreach (['ANN  exam', 'ord-1001', 'ord-7802', 'amlodipine 5', $this->patient->patient_code] as $text) {
            $this->assertSame(['ORD-1001'], $this->codesFound(['search' => $text]), $text);
        }
        $this->assertSame(['ORD-1002'], $this->codesFound(['search' => '0%']));
        $this->assertSame([], $this->codesFound(['search' => "' or 1=1 --"]));
        $this->assertSame(['ORD-1002'], $this->codesFound(['source' => 'nhs_app']));
        // The tabs stay when nothing is found.
        $this->search(['search' => 'RX-ORD-9999'])->assertJsonPath('data.meta.total', 0)->assertJsonPath('data.counts.all', 2);

        foreach ([['search' => ['x']], ['search' => str_repeat('a', 121)], ['tab' => 'late'], ['status' => ['x']], ['days' => 31], ['page' => 0], ['patient_id' => 'x']] as $wrong) {
            $this->browser->post(self::URL.'/search', $wrong)->assertUnprocessable();
        }
    }

    /** OR-05: the period never hides an order that still needs work. */
    public function test_the_date_filter_hides_only_old_delivered_orders(): void
    {
        $this->newOrder();
        $this->orderIn('delivered');
        Order::query()->update(['created_at' => '2026-10-01 10:00:00']);

        $this->assertSame(['ORD-1001'], $this->codesFound());
        $this->search()->assertJsonPath('data.counts.delivered', 0);
        $this->assertCount(2, $this->codesFound(['days' => null]));
        $this->assertCount(2, $this->codesFound(['days' => 90]));
    }

    /** OR-51 */
    public function test_a_patient_sees_the_orders_of_linked_records_too(): void
    {
        $other = $this->newPatient();
        $this->newOrder();
        $this->newOrder(['patient_id' => $other->id]);
        $this->newOrder(['patient_id' => $this->newPatient()->id]);
        $other->forceFill(['linked_to_patient_id' => $this->patient->id])->save();

        foreach ([$this->patient, $other] as $patient) {
            $this->assertSame(['ORD-1002', 'ORD-1001'], $this->codesFound(['patient_id' => $patient->id]));
        }
        $this->assertSame(['ORD-1002', 'ORD-1001'], $this->codesFound(['search' => 'Ann Example']));
    }

    /** The number of queries does not grow with the rows. */
    public function test_a_page_is_loaded_together(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->search();

            return count(DB::getQueryLog());
        };
        $this->newOrder();
        $before = $count();
        for ($i = 0; $i < 5; $i++) {
            $this->newOrder(['patient_id' => $this->newPatient()->id]);
        }

        $this->assertSame($before, $count());
    }
}
