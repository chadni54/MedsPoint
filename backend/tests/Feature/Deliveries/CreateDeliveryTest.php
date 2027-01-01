<?php

namespace Tests\Feature\Deliveries;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Repositories\DeliveryRepository;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class CreateDeliveryTest extends DeliveriesTestCase
{
    public function test_a_packed_order_gets_a_scheduled_request(): void
    {
        $order = $this->orderIn('packed');

        // Fields that only the server sets are ignored.
        $response = $this->send($this->deliveryForm($order, [
            'status' => 'delivered', 'request_code' => 'DR-9', 'created_by' => 'someone', 'nhs_number' => '9990000026', 'full_name' => 'Somebody Else',
        ]))->assertCreated()->assertJsonPath('message', 'Delivery request DR-1001 created and scheduled for 28/12/2026');

        $this->browser->get(self::DELIVERIES.'/'.$response->json('data.delivery.id'))
            ->assertOk()
            ->assertJsonPath('data.delivery.request_code', 'DR-1001')
            ->assertJsonPath('data.delivery.status', 'scheduled')
            ->assertJsonPath('data.delivery.patient.full_name', 'Ann Example')
            ->assertJsonPath('data.delivery.patient.nhs_number', '9990000018')
            ->assertJsonPath('data.delivery.order.rxweb_order_ref', $order->rxweb_order_ref)
            ->assertJsonPath('data.delivery.order.entered_by', $this->user->full_name)
            ->assertJsonPath('data.delivery.package.package_code', 'PK-1001')
            ->assertJsonPath('data.delivery.package.ready_at', '2026-12-22T11:15:00+00:00')
            ->assertJsonPath('data.delivery.order.order_code', $order->order_code)
            ->assertJsonPath('data.delivery.address', '1 Test Street, Manchester')
            ->assertJsonPath('data.delivery.postcode', 'M1 1AE')
            ->assertJsonPath('data.delivery.delivery_date', '2026-12-28')
            ->assertJsonPath('data.delivery.note', 'Ring the side door')
            ->assertJsonPath('data.delivery.created_by', $this->user->full_name)
            ->assertJsonPath('data.delivery.events.0.event', 'created')
            ->assertJsonPath('data.delivery.events.0.done_by', $this->user->full_name);

        // The order leaves with the rider, not now. Stock does not change either.
        $this->assertSame('packed', $order->refresh()->status->value);
        $this->assertSame(1, DB::table('order_items')->where('order_id', $order->id)->count());
    }

    #[DataProvider('ordersThatAreNotReady')]
    public function test_an_order_that_is_not_packed_is_refused(string $status): void
    {
        $this->send($this->deliveryForm($this->orderIn($status)))
            ->assertUnprocessable()
            ->assertJsonPath('errors.order_id.0', 'Pack this order before you create a delivery request.');
    }

    /** @return array<string, array{string}> */
    public static function ordersThatAreNotReady(): array
    {
        return ['received' => ['received'], 'dispensing' => ['dispensing'], 'delivered' => ['delivered']];
    }

    public function test_an_order_of_another_patient_looks_like_one_that_does_not_exist(): void
    {
        $other = $this->orderIn('packed', ['patient_id' => $this->newPatient()->id]);
        $answers = array_map(
            fn (string $id) => $this->send($this->deliveryForm(changes: ['order_id' => $id]))->assertUnprocessable()->json('errors'),
            [$other->id, '019b7400-0000-7000-8000-000000000999'],
        );

        $this->assertSame(['order_id' => ['Select an order.']], $answers[0]);
        $this->assertSame($answers[0], $answers[1]);
    }

    public function test_one_order_has_one_open_request(): void
    {
        $order = $this->orderIn('packed');
        $first = $this->newDelivery($order);

        $this->send($this->deliveryForm($order))
            ->assertUnprocessable()
            ->assertJsonPath('errors.order_id.0', 'This order already has an open delivery request: DR-1001.');

        // A refused request leaves no gap in the numbers.
        $this->cancelling($first)->assertOk();
        $this->assertSame('DR-1002', $this->newDelivery($order)->request_code);
    }

    public function test_the_index_decides_when_two_people_save_at_the_same_moment(): void
    {
        // Hides the other request from the checks, as if both people passed them before either saved.
        $deliveries = new class extends DeliveryRepository
        {
            public int $hidden = 0;

            public function openForOrder(string $orderId): ?DeliveryRequest
            {
                return $this->hidden-- > 0 ? null : parent::openForOrder($orderId);
            }
        };
        $this->app->instance(DeliveryRepository::class, $deliveries);
        $order = $this->orderIn('packed');
        $this->newDelivery($order);
        // One check by the form and one before saving.
        $deliveries->hidden = 2;

        $this->send($this->deliveryForm($order))
            ->assertUnprocessable()
            ->assertJsonPath('errors.order_id.0', 'This order already has an open delivery request: DR-1001.');

        $this->assertSame(-1, $deliveries->hidden);
        $this->assertSame(1, DeliveryRequest::query()->count());
        $this->assertSame(1001, DB::table('number_sequences')->where('name', 'delivery_requests')->value('last_number'));
    }

    public function test_the_index_and_the_enum_know_the_same_open_statuses(): void
    {
        $delivery = $this->newDelivery();

        foreach (DeliveryStatus::cases() as $status) {
            $this->moveTo($delivery, $status->value, ['cancel_reason' => $status === DeliveryStatus::Cancelled ? 'Test' : null]);
            $this->assertSame($status->isOpen(), DB::table('delivery_requests')->value('open_order_id') !== null, $status->value);
        }
    }

    public function test_a_failed_delivery_is_rescheduled_and_gets_no_second_request(): void
    {
        $order = $this->orderIn('packed');
        $this->moveTo($this->newDelivery($order), 'failed');
        $order->forceFill(['status' => 'failed'])->save();

        $this->send($this->deliveryForm($order))->assertUnprocessable()
            ->assertJsonPath('errors.order_id.0', 'This order has a failed delivery: DR-1001. Reschedule that one.');

        $this->assertSame(['DR-1001'], $this->found(['order_id' => $order->id]));
    }

    public function test_a_patient_can_have_two_open_requests_for_two_orders(): void
    {
        $this->newDelivery();
        $second = $this->orderIn('packed');

        $this->browser->get(self::DELIVERIES."/form/{$this->patient->id}")
            ->assertOk()
            ->assertJsonPath('data.form.open_deliveries.0.request_code', 'DR-1001')
            // The order of DR-1001 cannot be chosen again.
            ->assertJsonCount(1, 'data.form.orders')
            ->assertJsonPath('data.form.orders.0.id', $second->id);

        $this->newDelivery($second);
    }

    public function test_the_form_has_what_staff_can_choose(): void
    {
        $this->patient->forceFill(['delivery_note' => 'Blue door'])->save();
        $this->addressOf($this->patient, '9 Work Road', false);
        $this->orderIn('received');

        $this->browser->get(self::DELIVERIES."/form/{$this->patient->id}")
            ->assertOk()
            ->assertJsonPath('data.form.patient.delivery_note', 'Blue door')
            ->assertJsonPath('data.form.patient.mobile', $this->patient->mobile)
            ->assertJsonPath('data.form.addresses.0.is_primary', true)
            ->assertJsonCount(2, 'data.form.addresses')
            ->assertJsonCount(0, 'data.form.orders')
            ->assertJsonPath('data.form.has_orders', true)
            ->assertJsonPath('data.form.dates', ['first' => '2026-12-22', 'last' => '2027-02-20', 'normal' => '2026-12-26']);

        $packed = $this->orderIn('packed');
        $this->browser->get(self::DELIVERIES."/form/{$this->patient->id}")
            ->assertJsonPath('data.form.orders.0.order_code', $packed->order_code)
            ->assertJsonPath('data.form.orders.0.rxweb_order_ref', $packed->rxweb_order_ref)
            ->assertJsonPath('data.form.orders.0.package_code', 'PK-1001')
            ->assertJsonCount(1, 'data.form.orders.0.medicines');
    }

    public function test_a_packed_order_without_a_package_is_refused(): void
    {
        $order = $this->orderIn('packed');
        DB::table('packages')->delete();

        $this->send($this->deliveryForm($order))->assertUnprocessable()
            ->assertJsonPath('errors', ['order_id' => ['Pack this order before you create a delivery request.']]);
        $this->browser->get(self::DELIVERIES."/form/{$this->patient->id}")->assertOk()->assertJsonCount(0, 'data.form.orders');
    }

    public function test_an_address_can_be_typed_for_one_delivery(): void
    {
        $this->address->forceFill(['is_active' => false])->save();
        $order = $this->orderIn('packed');

        $this->send($this->deliveryForm($order, ['address' => ' ', 'postcode' => null]))->assertUnprocessable()
            ->assertJsonPath('errors', ['address' => ['Add the delivery address.'], 'postcode' => ['Add the postcode.']]);
        $this->send($this->deliveryForm($order, ['postcode' => 'London']))->assertUnprocessable()
            ->assertJsonPath('errors', ['postcode' => ['Enter a valid UK postcode.']]);

        $delivery = $this->newDelivery($order, ['address' => ' 18  Sample Avenue ', 'postcode' => 'm11ae']);

        $this->assertSame(['18 Sample Avenue', 'M1 1AE', null], [$delivery->address, $delivery->postcode, $delivery->patient_address_id]);
        // The patient still has no address.
        $this->assertSame(0, $this->patient->addresses()->count());
    }

    public function test_a_saved_address_is_recognised(): void
    {
        $foreign = $this->addressOf($this->newPatient(), '3 Other Street');

        $this->assertSame($this->address->id, $this->newDelivery()->patient_address_id);
        $this->assertNull($this->newDelivery(changes: ['address' => $foreign->address])->patient_address_id);
    }

    public function test_later_changes_to_the_patient_do_not_move_the_delivery(): void
    {
        $delivery = $this->newDelivery();

        $this->address->forceFill(['address' => '99 New Street', 'postcode' => 'M9 9ZZ'])->save();
        $this->patient->forceFill(['delivery_note' => 'New note'])->save();

        $this->browser->get(self::DELIVERIES."/{$delivery->id}")
            ->assertJsonPath('data.delivery.address', '1 Test Street, Manchester')
            ->assertJsonPath('data.delivery.postcode', 'M1 1AE')
            ->assertJsonPath('data.delivery.note', 'Ring the side door');
    }

    public function test_an_emptied_note_stays_empty(): void
    {
        $this->patient->forceFill(['delivery_note' => 'Ring the bell'])->save();

        $this->assertNull($this->newDelivery(changes: ['note' => '  '])->note);
        $this->assertSame('Ring the bell', $this->patient->refresh()->delivery_note);
    }

    public function test_a_same_day_delivery_is_always_today_in_the_uk(): void
    {
        $this->assertSame('2026-12-22', $this->newDelivery(changes: ['delivery_type' => 'same_day', 'delivery_date' => '2026-12-30'])->delivery_date);

        // 00:30 on 2 July in the UK is still 1 July in UTC.
        $order = $this->orderIn('packed');
        $this->travelTo('2027-07-01 23:30:00');
        [, $this->browser] = $this->signIn('pharmacy_staff');
        $form = $this->deliveryForm($order, ['delivery_type' => 'same_day']);
        unset($form['delivery_date']);

        $this->send($form)->assertCreated()->assertJsonPath('message', 'Delivery request DR-1002 created and scheduled for 02/07/2027');
    }

    public function test_the_delivery_date_is_from_today_to_60_days_ahead(): void
    {
        $order = $this->orderIn('packed');
        $answer = fn (?string $date) => $this->send($this->deliveryForm($order, ['delivery_date' => $date]))->json('errors.delivery_date.0');

        $this->assertSame('Enter today or a later date.', $answer('2026-12-21'));
        $this->assertSame('Enter a date within 60 days.', $answer('2027-02-21'));
        $this->assertSame('Enter a delivery date.', $answer(null));
        $this->assertSame('Enter a delivery date.', $answer('2026-02-30'));
        $this->newDelivery($order, ['delivery_date' => '2026-12-22']);
        $this->newDelivery(changes: ['delivery_date' => '2027-02-20']);
    }

    public function test_a_neighbour_has_a_name_and_a_door_number(): void
    {
        $order = $this->orderIn('packed');

        $this->send($this->deliveryForm($order, ['neighbour_name' => 'Pat Example', 'neighbour_door' => ' ']))
            ->assertUnprocessable()->assertJsonPath('errors', ['neighbour_door' => ['Enter the door number.']]);
        $this->send($this->deliveryForm($order, ['neighbour_door' => '14B']))
            ->assertUnprocessable()->assertJsonPath('errors', ['neighbour_name' => ["Enter the neighbour's name."]]);

        $delivery = $this->newDelivery($order, ['neighbour_name' => ' Pat  Example ', 'neighbour_door' => '14B']);
        $this->assertSame(['Pat Example', '14B'], [$delivery->neighbour_name, $delivery->neighbour_door]);
    }

    public function test_all_problems_are_shown_at_once(): void
    {
        $errors = $this->send($this->deliveryForm($this->orderIn('received'), [
            'address' => null, 'delivery_type' => 'special', 'delivery_date' => '', 'note' => str_repeat('a', 251),
        ]))->assertUnprocessable()->json('errors');

        $this->assertEqualsCanonicalizing(['address', 'delivery_type', 'delivery_date', 'note', 'order_id'], array_keys($errors));
        $this->assertSame(['Select a patient.'], $this->send([])->assertUnprocessable()->json('errors.patient_id'));
    }

    public function test_an_inactive_patient_is_refused(): void
    {
        $form = $this->deliveryForm();
        $this->patient->forceFill(['status' => 'inactive'])->save();

        $this->send($form)->assertConflict()->assertJsonPath('code', 'PATIENT_INACTIVE');
        $this->assertSame(0, DeliveryRequest::query()->count());
    }

    public function test_a_linked_record_saves_on_its_main_record(): void
    {
        $linked = $this->newPatient();
        $order = $this->orderIn('packed', ['patient_id' => $linked->id]);
        $linked->forceFill(['linked_to_patient_id' => $this->patient->id])->save();

        $delivery = $this->newDelivery($order, ['patient_id' => $linked->id]);

        $this->assertSame($this->patient->id, $delivery->patient_id);
        $this->assertSame(['DR-1001'], $this->found(['patient_id' => $linked->id]));
    }
}
