<?php

namespace Tests\Feature\Deliveries;

use App\Domains\Deliveries\Models\DeliveryRequestEvent;
use LogicException;

class EditAndCancelTest extends DeliveriesTestCase
{
    public function test_staff_edit_a_scheduled_request(): void
    {
        $delivery = $this->newDelivery();
        $work = $this->addressOf($this->patient, '9 Work Road', false);

        $this->editing($delivery, [
            'delivery_date' => '2026-12-29', 'address' => '9 Work Road', 'note' => null, 'neighbour_name' => 'Pat Example', 'neighbour_door' => '14',
            // The patient and order cannot change.
            'order_id' => $this->orderIn('packed')->id, 'patient_id' => $this->newPatient()->id, 'status' => 'delivered',
        ])->assertOk()->assertJsonPath('message', 'Delivery request DR-1001 saved')->assertJsonPath('data.delivery.version', 2);

        $details = $this->browser->get(self::DELIVERIES."/{$delivery->id}")
            ->assertJsonPath('data.delivery.delivery_date', '2026-12-29')
            ->assertJsonPath('data.delivery.address', '9 Work Road')
            ->assertJsonPath('data.delivery.note', null)
            ->assertJsonPath('data.delivery.status', 'scheduled')
            ->assertJsonPath('data.delivery.patient.id', $this->patient->id)
            ->assertJsonPath('data.delivery.order.id', $delivery->order_id)
            ->json('data.delivery.events.1');

        $this->assertSame($work->id, $delivery->refresh()->patient_address_id);
        $this->assertSame('edited', $details['event']);
        $this->assertEqualsCanonicalizing(['delivery_date', 'neighbour_name', 'neighbour_door', 'note', 'address'], $details['changed_fields']);
    }

    public function test_the_history_has_no_personal_details(): void
    {
        $delivery = $this->newDelivery();
        $this->editing($delivery, [
            'note' => 'Secret note', 'neighbour_name' => 'Pat Example', 'neighbour_door' => '14', 'delivery_date' => '2026-12-29',
            'address' => '9 Work Road',
        ])->assertOk();

        $details = DeliveryRequestEvent::query()->get()->last()->details;
        $this->assertSame(['2026-12-28', '2026-12-29'], $details['delivery_date']);
        foreach (['Secret', 'Pat', 'Work Road'] as $text) {
            $this->assertStringNotContainsString($text, json_encode($details));
        }
    }

    public function test_the_copied_address_stays_when_the_patient_moves(): void
    {
        $delivery = $this->newDelivery();
        $this->address->forceFill(['address' => '99 New Street'])->save();

        $this->editing($delivery, ['note' => 'Other note'])->assertOk();
        $this->assertSame(['1 Test Street, Manchester', $this->address->id], [$delivery->refresh()->address, $delivery->patient_address_id]);

        $this->editing($delivery, ['address' => '4 Typed Road'])->assertOk();
        $this->assertSame(['4 Typed Road', null], [$delivery->refresh()->address, $delivery->patient_address_id]);

        $this->editing($delivery, ['address' => ''])->assertUnprocessable()->assertJsonPath('errors.address.0', 'Add the delivery address.');
        $this->assertSame('99 New Street', $this->address->refresh()->address);
    }

    public function test_saving_without_a_change_adds_nothing(): void
    {
        $delivery = $this->newDelivery();

        $this->editing($delivery)->assertOk()->assertJsonPath('data.delivery.version', 1);

        $this->assertSame(1, $delivery->events()->count());
    }

    public function test_a_request_of_an_inactive_patient_can_still_be_edited(): void
    {
        $delivery = $this->newDelivery();
        $this->patient->forceFill(['status' => 'inactive'])->save();

        $this->browser->get(self::DELIVERIES."/form/{$this->patient->id}")->assertOk()->assertJsonPath('data.form.patient.status', 'inactive');
        $this->editing($delivery, ['note' => 'Other note'])->assertOk();
    }

    public function test_an_old_version_is_refused(): void
    {
        $delivery = $this->newDelivery();
        $this->editing($delivery, ['note' => 'First'])->assertOk();

        $this->editing($delivery, ['note' => 'Second'])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->cancelling($delivery)->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');

        $this->assertSame('First', $delivery->refresh()->note);
    }

    public function test_staff_cancel_with_a_reason(): void
    {
        $order = $this->orderIn('packed');
        $delivery = $this->newDelivery($order);
        $this->cancelling($delivery, ['reason' => ' '])->assertUnprocessable()->assertJsonPath('errors.reason.0', 'Enter a reason.');

        $this->travel(2)->minutes();
        $this->cancelling($delivery)->assertOk()->assertJsonPath('message', 'Delivery request DR-1001 cancelled');

        $this->browser->get(self::DELIVERIES."/{$delivery->id}")
            ->assertJsonPath('data.delivery.status', 'cancelled')
            ->assertJsonPath('data.delivery.cancel_reason', 'Wrong order')
            ->assertJsonPath('data.delivery.status_changed_at', '2026-12-22T11:17:00+00:00')
            ->assertJsonPath('data.delivery.events.1.event', 'cancelled');
        $this->assertSame('packed', $order->refresh()->status->value);
    }

    public function test_only_a_scheduled_request_can_change(): void
    {
        $delivery = $this->newDelivery();

        foreach (['rider_assigned' => 'Rider assigned', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered', 'failed' => 'Failed'] as $status => $label) {
            $this->moveTo($delivery, $status);

            foreach ([$this->editing($delivery, ['note' => 'New']), $this->cancelling($delivery)] as $response) {
                $response->assertConflict()->assertJsonPath('code', 'WRONG_STATUS')
                    ->assertJsonPath('message', "This is not possible any more. The delivery is now: {$label}.");
            }
        }
    }

    public function test_requests_are_never_deleted(): void
    {
        $this->expectException(LogicException::class);

        $this->newDelivery()->delete();
    }
}
