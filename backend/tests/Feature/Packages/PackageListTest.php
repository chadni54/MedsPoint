<?php

namespace Tests\Feature\Packages;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Patients\Models\PatientAddress;
use Illuminate\Support\Facades\DB;

class PackageListTest extends PackagesTestCase
{
    /** PAC-01, PAC-03, PAC-08 */
    public function test_what_is_not_packed_comes_first_and_then_the_newest_package(): void
    {
        $this->packed('B-001');
        $package = $this->packed('B-002');
        $this->newOrder();
        $this->dispensingOrder();
        $this->dispensedOrder();
        $this->travel(1)->minutes();
        $this->dispensedOrder();

        // ORD-1003 is not dispensed, and ORD-1004 is still being checked.
        $this->assertSame(['ORD-1005', 'ORD-1006', 'ORD-1002', 'ORD-1001'], $this->found());
        $rows = $this->browser->post(self::PACKAGES.'/search')->assertJsonPath('data.meta.total', 4)->json('data.packages');
        $patient = ['id' => $this->patient->id, 'full_name' => 'Ann Example'];

        $this->assertSame([null, null, null, 'to_pack', null], [$rows[0]['id'], $rows[0]['package_code'], $rows[0]['delivery'], $rows[0]['status'], $rows[0]['ready_at']]);
        $this->assertSame([
            'id' => $package->id, 'package_code' => 'PK-1002', 'order' => ['id' => $package->order_id, 'order_code' => 'ORD-1002'],
            'patient' => $patient, 'delivery' => null, 'status' => 'ready', 'ready_at' => '2026-12-22T11:15:00+00:00',
        ], $rows[2]);
    }

    public function test_codes_are_sorted_as_numbers(): void
    {
        DB::table('number_sequences')->where('name', 'packages')->update(['last_number' => 9998]);
        $this->packed('B-001');
        $this->packed('B-002');

        $this->assertSame(['PK-10000', 'PK-9999'], $this->browser->post(self::PACKAGES.'/search')->json('data.packages.*.package_code'));
    }

    /** PAC-02, PAC-06 */
    public function test_the_tabs_and_their_counts(): void
    {
        $this->dispensedOrder();
        foreach (['received', 'dispensing', 'packed', 'out_for_delivery', 'failed', 'delivered'] as $status) {
            $this->orderIn($status);
        }
        $counts = ['all' => 5, 'to_pack' => 1, 'ready' => 1, 'out_for_delivery' => 2, 'delivered' => 1];

        foreach ([[], ['tab' => 'ready'], ['search' => 'nobody'], ['status' => 'failed']] as $filters) {
            $this->browser->post(self::PACKAGES.'/search', $filters)->assertOk()->assertJsonPath('data.counts', $counts);
        }

        $this->assertSame(['ORD-1001'], $this->found(['tab' => 'to_pack']));
        $this->assertSame(['ORD-1006', 'ORD-1005'], $this->found(['tab' => 'out_for_delivery']));
        $this->assertSame(['ORD-1006'], $this->found(['status' => 'failed']));
        $this->browser->post(self::PACKAGES.'/search', ['tab' => 'failed'])->assertUnprocessable();
    }

    /** PAC-07 */
    public function test_the_date_filter_hides_only_old_delivered_packages(): void
    {
        $this->orderIn('packed');
        $this->orderIn('delivered');
        $this->travel(40)->days();
        [, $this->browser] = $this->signIn('pharmacy_staff');

        $this->assertSame(['ORD-1001'], $this->found());
        $this->assertSame(['ORD-1002', 'ORD-1001'], $this->found(['days' => 90]));
        $this->assertSame(['ORD-1002', 'ORD-1001'], $this->found(['days' => null]));
        $this->browser->post(self::PACKAGES.'/search', ['days' => 12])->assertUnprocessable();
    }

    /** PAC-04, PAC-05 */
    public function test_the_search(): void
    {
        $this->packed('B-001');
        $other = $this->newPatient(['full_name' => 'Ben Sample']);
        $this->packed('CODE-77', $this->dispensedOrder(['patient_id' => $other->id]));

        foreach (['pk-1002', 'ord-1002', ' ben  SAMPLE', $other->patient_code, 'code-77'] as $text) {
            $this->assertSame(['ORD-1002'], $this->found(['search' => $text]), $text);
        }
        // A part of a barcode could belong to many packages.
        $this->assertSame([], $this->found(['search' => 'code-7']));
        $this->assertSame([], $this->found(['search' => '%']));
    }

    /** PAC-22, PAC-23 */
    public function test_the_delivery_request_that_is_not_cancelled_is_shown(): void
    {
        $package = $this->packed();
        $first = $this->deliveryOf($package->order_id, 1);
        $shown = fn () => [
            $this->browser->post(self::PACKAGES.'/search')->json('data.packages.0.delivery.request_code'),
            $this->browser->get(self::PACKAGES."/{$package->id}")->json('data.package.delivery.request_code'),
        ];
        $this->assertSame(['DR-1', 'DR-1'], $shown());

        DB::table('delivery_requests')->where('id', $first->id)->update(['status' => 'failed']);
        $second = $this->deliveryOf($package->order_id, 2);
        $this->assertSame(['DR-2', 'DR-2'], $shown());

        DB::table('delivery_requests')->where('id', $second->id)->update(['status' => 'cancelled', 'cancel_reason' => 'Test']);
        $this->assertSame(['DR-1', 'DR-1'], $shown());
    }

    /** PAC-09 */
    public function test_more_rows_need_no_more_queries(): void
    {
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->found();

            return count(DB::getQueryLog());
        };

        $this->deliveryOf($this->packed('B-001')->order_id, 1);
        $before = $queries();
        $this->deliveryOf($this->packed('B-002')->order_id, 2);
        $this->dispensedOrder();

        $this->assertSame($before, $queries());
    }

    private function deliveryOf(string $orderId, int $number): DeliveryRequest
    {
        $address = (new PatientAddress)->forceFill([
            'patient_id' => $this->patient->id, 'address' => '1 Test Street', 'postcode' => 'M1 1AE',
            'is_primary' => false, 'is_active' => true, 'created_by' => $this->user->id,
        ]);
        $address->save();
        $delivery = (new DeliveryRequest)->forceFill([
            'request_number' => $number, 'request_code' => "DR-{$number}", 'patient_id' => $this->patient->id, 'order_id' => $orderId,
            'patient_address_id' => $address->id, 'address' => $address->address, 'postcode' => $address->postcode, 'delivery_type' => 'normal',
            'delivery_date' => '2026-12-28', 'status' => 'scheduled', 'status_changed_at' => now(), 'created_by' => $this->user->id,
        ]);
        $delivery->save();

        return $delivery;
    }
}
