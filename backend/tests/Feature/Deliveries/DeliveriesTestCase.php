<?php

namespace Tests\Feature\Deliveries;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Orders\Models\Order;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Orders\OrdersTestCase;
use Tests\Support\Browser;

/** It is 22 December 2026 in every test, as in the Orders tests. */
abstract class DeliveriesTestCase extends OrdersTestCase
{
    protected const DELIVERIES = '/api/v1/deliveries';

    protected PatientAddress $address;

    protected function setUp(): void
    {
        parent::setUp();

        config(['deliveries.limits.writes_per_minute' => 1000]);
        $this->address = $this->addressOf($this->patient, '1 Test Street, Manchester');
    }

    protected function addressOf(Patient $patient, string $address, bool $isPrimary = true): PatientAddress
    {
        $saved = (new PatientAddress)->forceFill([
            'patient_id' => $patient->id, 'address' => $address, 'postcode' => 'M1 1AE',
            'is_primary' => $isPrimary, 'is_active' => true, 'created_by' => $this->user->id,
        ]);
        $saved->save();

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function deliveryForm(?Order $order = null, array $changes = []): array
    {
        return [
            'patient_id' => $this->patient->id,
            'order_id' => ($order ?? $this->orderIn('packed'))->id,
            'address' => $this->address->address,
            'postcode' => $this->address->postcode,
            'delivery_type' => 'normal',
            'delivery_date' => '2026-12-28',
            'neighbour_name' => null,
            'neighbour_door' => null,
            'note' => 'Ring the side door',
            ...$changes,
        ];
    }

    /** @param array<string, mixed> $form */
    protected function send(array $form, ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::DELIVERIES, $form);
    }

    /** @param array<string, mixed> $changes */
    protected function newDelivery(?Order $order = null, array $changes = []): DeliveryRequest
    {
        $id = $this->send($this->deliveryForm($order, $changes))->assertCreated()->json('data.delivery.id');

        return DeliveryRequest::query()->findOrFail($id);
    }

    /**
     * Straight to a status: the rider app and the module for returns do not exist yet.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function moveTo(DeliveryRequest $delivery, string $status, array $attributes = []): DeliveryRequest
    {
        DB::table('delivery_requests')->where('id', $delivery->id)->update(['status' => $status, ...$attributes]);

        return $delivery->refresh();
    }

    /** @param array<string, mixed> $changes */
    protected function editing(DeliveryRequest $delivery, array $changes = []): TestResponse
    {
        return $this->browser->patch(self::DELIVERIES."/{$delivery->id}", [
            'version' => $delivery->version, 'address' => $delivery->address, 'postcode' => $delivery->postcode, 'delivery_type' => $delivery->delivery_type->value, 'delivery_date' => $delivery->delivery_date,
            'neighbour_name' => $delivery->neighbour_name, 'neighbour_door' => $delivery->neighbour_door, 'note' => $delivery->note, ...$changes,
        ]);
    }

    /** @param array<string, mixed> $changes */
    protected function cancelling(DeliveryRequest $delivery, array $changes = []): TestResponse
    {
        return $this->browser->post(self::DELIVERIES."/{$delivery->id}/cancel", [
            'version' => $delivery->version, 'reason' => 'Wrong order', ...$changes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string> The codes, in the order of the list.
     */
    protected function found(array $filters = []): array
    {
        return array_column($this->browser->post(self::DELIVERIES.'/search', $filters)->assertOk()->json('data.deliveries'), 'request_code');
    }
}
