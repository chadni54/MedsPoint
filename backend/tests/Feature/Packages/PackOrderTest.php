<?php

namespace Tests\Feature\Packages;

use App\Domains\Packages\Models\Package;
use App\Domains\Packages\Repositories\PackageRepository;
use Illuminate\Support\Facades\DB;
use LogicException;

class PackOrderTest extends PackagesTestCase
{
    private const MISSING = 'Put every medicine in the package, or go back to the order.';

    /** PAC-12, PAC-18 to PAC-21 */
    public function test_a_dispensed_order_becomes_a_ready_package(): void
    {
        $order = $this->dispensedOrder(['items' => [$this->item($this->amlodipine), $this->item($this->ramipril)]]);
        $this->browser->get(self::PACKAGES."/form/{$order->id}")->assertOk()->assertJsonPath('data.form', [
            'order' => ['id' => $order->id, 'order_code' => 'ORD-1001', 'rxweb_order_ref' => $order->rxweb_order_ref, 'dispensed_at' => '2026-12-22T11:15:00+00:00'],
            'patient' => ['id' => $this->patient->id, 'patient_code' => $this->patient->patient_code, 'full_name' => 'Ann Example'],
            'medicines' => $order->items->map(fn ($item) => ['id' => $item->id, 'label' => $item->label(), 'quantity_label' => $item->quantityLabel()])->all(),
        ]);
        $stock = $this->amlodipine->refresh()->usableStock();

        $this->travelTo('2026-12-22 11:20:00');
        $id = $this->packing($order, ['status' => 'delivered', 'package_code' => 'PK-9'])->assertCreated()
            ->assertJsonPath('message', 'Package PK-1001 is ready')->json('data.package.id');

        $this->browser->get(self::PACKAGES."/{$id}")->assertOk()
            ->assertJsonPath('data.package.package_code', 'PK-1001')
            ->assertJsonPath('data.package.status', 'ready')
            ->assertJsonPath('data.package.barcode', '7805001')
            ->assertJsonPath('data.package.ready_at', '2026-12-22T11:20:00+00:00')
            ->assertJsonPath('data.package.packed_by', $this->user->full_name)
            ->assertJsonPath('data.package.order.order_code', 'ORD-1001')
            ->assertJsonCount(2, 'data.package.medicines')
            ->assertJsonPath('data.package.delivery', null)
            ->assertJsonPath('data.package.events.*.event', ['received', 'dispensing_started', 'dispensing_finished', 'packed']);
        $this->assertSame('packed', $order->refresh()->status->value);
        $this->assertSame($stock, $this->amlodipine->refresh()->usableStock());
    }

    /** PAC-15 */
    public function test_a_missing_medicine_and_barcode_are_shown_at_once(): void
    {
        $order = $this->dispensedOrder(['items' => [$this->item($this->amlodipine), $this->item($this->ramipril)]]);
        [$first] = $order->items->modelKeys();

        $this->packing($order, ['item_ids' => [$first], 'barcode' => ' '])->assertUnprocessable()
            ->assertJsonPath('errors', ['barcode' => ['Scan or type the barcode number.'], 'item_ids' => [self::MISSING]]);

        $other = $this->dispensedOrder()->items->sole()->id;
        foreach ([[], [$first, $first], [$first, $other], [...$order->items->modelKeys(), $other]] as $ids) {
            $this->packing($order, ['item_ids' => $ids])->assertUnprocessable()->assertJsonPath('errors', ['item_ids' => [self::MISSING]]);
        }

        foreach (['x', ['x'], ['a' => $first], null] as $wrong) {
            $this->packing($order, ['item_ids' => $wrong])->assertUnprocessable();
        }

        $this->assertSame('dispensing', $order->refresh()->status->value);
        $this->assertSame(0, Package::query()->count());
    }

    public function test_the_order_of_the_medicines_does_not_matter(): void
    {
        $order = $this->dispensedOrder(['items' => [$this->item($this->amlodipine), $this->item($this->ramipril)]]);

        $this->packing($order, ['item_ids' => array_reverse($order->items->modelKeys())])->assertCreated();
    }

    /** PAC-14, PAC-16 */
    public function test_a_barcode_is_text_and_is_used_once(): void
    {
        $this->assertSame('0078050', $this->packed(' 0078050 ')->barcode);
        $this->assertSame('AB-12', $this->packed('ab-12')->barcode);

        $order = $this->dispensedOrder();
        $this->packing($order, ['barcode' => 'Ab-12'])->assertUnprocessable()
            ->assertJsonPath('errors.barcode.0', 'This barcode is already on package PK-1002. Scan a new one.');
        foreach (['123', 'AB 12', 'AB_12', str_repeat('1', 51), "1234\n5"] as $wrong) {
            $this->packing($order, ['barcode' => $wrong])->assertUnprocessable()
                ->assertJsonPath('errors.barcode.0', 'Check the barcode number. Use 4 to 50 letters, digits or hyphens.');
        }
        $this->packing($order, ['barcode' => ['x']])->assertUnprocessable()->assertJsonValidationErrors('barcode');
        $this->packing($order, ['barcode' => '9990000018'])->assertUnprocessable()
            ->assertJsonPath('errors.barcode.0', 'This is the NHS number. Scan the barcode of the package.');

        // The refused ones left no gap.
        $this->assertSame('PK-1003', $this->packed('NEW-1', $order)->package_code);
    }

    public function test_the_index_decides_when_two_people_use_one_barcode_at_the_same_moment(): void
    {
        // Hides the other package from the checks, as if both people passed them before either saved.
        $packages = new class extends PackageRepository
        {
            public int $hidden = 0;

            public function findByBarcode(string $barcode): ?Package
            {
                return $this->hidden-- > 0 ? null : parent::findByBarcode($barcode);
            }
        };
        $this->app->instance(PackageRepository::class, $packages);
        $this->packed();
        $order = $this->dispensedOrder();
        // One check by the form and one before saving.
        $packages->hidden = 2;

        $this->packing($order)->assertUnprocessable()
            ->assertJsonPath('errors.barcode.0', 'This barcode is already on package PK-1001. Scan a new one.');

        $this->assertSame(-1, $packages->hidden);
        // Everything is undone: the order can still be packed.
        $this->assertSame('dispensing', $order->refresh()->status->value);
        $this->assertSame(['received', 'dispensing_started', 'dispensing_finished'], $order->events->map(fn ($event) => $event->event->value)->all());
        $this->assertSame(1001, DB::table('number_sequences')->where('name', 'packages')->value('last_number'));
    }

    /** PAC-17 */
    public function test_only_a_dispensed_order_is_packed_and_only_once(): void
    {
        $checking = $this->dispensingOrder();
        $this->packing($checking)->assertConflict()->assertJsonPath('code', 'NOT_DISPENSED');
        $this->browser->get(self::PACKAGES."/form/{$checking->id}")->assertConflict()->assertJsonPath('code', 'NOT_DISPENSED');

        $order = $this->dispensedOrder();
        $this->packed(order: $order);

        foreach ([$order, $this->newOrder()] as $wrong) {
            $this->packing($wrong, ['barcode' => 'NEW-1'])->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
            $this->browser->get(self::PACKAGES."/form/{$wrong->id}")->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        }
        $this->assertSame(1, Package::query()->count());
    }

    /** Open point B2 */
    public function test_a_wrong_barcode_is_changed_while_the_package_is_ready(): void
    {
        $this->packed('USED-1');
        $package = $this->packed();
        $change = fn (string $barcode) => $this->browser->put(self::PACKAGES."/{$package->id}/barcode", ['barcode' => $barcode]);

        $change('used-1')->assertUnprocessable()->assertJsonPath('errors.barcode.0', 'This barcode is already on package PK-1001. Scan a new one.');
        $change('')->assertUnprocessable()->assertJsonPath('errors.barcode.0', 'Scan or type the barcode number.');
        $change('7805001')->assertOk();
        $change('new-2')->assertOk()->assertJsonPath('message', 'Barcode of PK-1002 saved');

        $events = $this->browser->get(self::PACKAGES."/{$package->id}")->assertJsonPath('data.package.barcode', 'NEW-2')->json('data.package.events');
        $this->assertCount(5, $events);
        $this->assertSame(['barcode_changed', '7805001', $this->user->full_name], [$events[4]['event'], $events[4]['old_barcode'], $events[4]['done_by']]);

        $package->order->forceFill(['status' => 'out_for_delivery'])->save();
        $change('NEW-3')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }

    public function test_packages_are_never_deleted(): void
    {
        $this->expectException(LogicException::class);

        $this->packed()->delete();
    }
}
