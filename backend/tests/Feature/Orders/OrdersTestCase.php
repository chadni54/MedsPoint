<?php

namespace Tests\Feature\Orders;

use App\Domains\GpRequests\Enums\ItemDecision;
use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Repositories\GpRequestRepository;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Orders\Models\Order;
use App\Domains\Packages\Models\Package;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Models\User;
use App\Shared\Support\NumberSequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

abstract class OrdersTestCase extends TestCase
{
    use RefreshDatabase;

    protected const URL = '/api/v1/orders';

    protected User $user;

    protected Browser $browser;

    protected GpSurgery $surgery;

    protected Patient $patient;

    protected Medicine $amlodipine;

    protected Medicine $ramipril;

    private int $lastReference = 7000;

    protected function setUp(): void
    {
        parent::setUp();

        // The sign in tests cover the limits. Here one person does many things in a minute.
        config(['orders.limits.writes_per_minute' => 1000]);
        $this->travelTo('2026-12-22 11:15:00');

        [$this->user, $this->browser] = $this->signIn('pharmacy_staff');
        $this->surgery = GpSurgery::factory()->withGp('Dr. Test Example')->create();
        $this->patient = $this->newPatient(['full_name' => 'Ann Example', 'nhs_number' => '9990000018']);
        $this->amlodipine = $this->medicine('Amlodipine', '5 mg', 420);
        $this->ramipril = $this->medicine('Ramipril', '5 mg', 260, 'capsules');
    }

    /** @return array{User, Browser} */
    protected function signIn(string $userType): array
    {
        $user = User::factory()->create(['user_type' => $userType]);
        $browser = new Browser($this);
        $browser->login($user->email)->assertOk();

        return [$user, $browser];
    }

    /** @param array<string, mixed> $attributes */
    protected function newPatient(array $attributes = []): Patient
    {
        return Patient::factory()->create(['gp_surgery_id' => $this->surgery->id, ...$attributes]);
    }

    protected function medicine(string $name, string $strength, int $stock = 100, string $unit = 'tablets'): Medicine
    {
        return Medicine::factory()->withStock($stock)->create(compact('name', 'strength', 'unit'));
    }

    /**
     * A new prescription from the GP.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function form(array $changes = []): array
    {
        return [
            'entry_way' => 'new_from_gp',
            'patient_id' => $this->patient->id,
            'rxweb_order_ref' => 'RX-ORD-'.++$this->lastReference,
            'gp_surgery_id' => $this->surgery->id,
            'gp_id' => $this->surgery->gps->first()->id,
            'prescription_date' => '2026-12-22',
            'prescription_type' => 'one_off',
            'set_reminder' => false,
            'items' => [$this->item($this->amlodipine)],
            ...$changes,
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function repeatForm(array $changes = []): array
    {
        return [
            ...collect($this->form())->except(['gp_surgery_id', 'gp_id'])->all(),
            'entry_way' => 'gp_repeat',
            'source' => 'nhs_app',
            'prescription_type' => 'repeat',
            'set_reminder' => true,
            ...$changes,
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function medspointForm(GpRequest $request, array $changes = []): array
    {
        return $this->repeatForm([
            'entry_way' => 'medspoint_repeat', 'source' => 'pharmacy_staff', 'gp_request_id' => $request->id, ...$changes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function item(Medicine $medicine, int $quantity = 30, array $changes = []): array
    {
        return [
            'medicine_id' => $medicine->id, 'quantity' => $quantity, 'days_of_supply' => 30, 'start_date' => '2026-12-23', ...$changes,
        ];
    }

    /** @param array<string, mixed> $changes */
    protected function newOrder(array $changes = []): Order
    {
        $id = $this->browser->post(self::URL, $this->form($changes))->assertCreated()->json('data.order.id');

        return Order::query()->findOrFail($id);
    }

    /**
     * Straight to a status, with the times that the database asks for, and a package once it is packed.
     *
     * @param  array<string, mixed>  $changes
     */
    protected function orderIn(string $status, array $changes = []): Order
    {
        $order = $this->newOrder($changes);
        $isStarted = $status !== 'received';
        $isDispensed = $isStarted && $status !== 'dispensing';

        $order->forceFill([
            'status' => $status,
            'dispensing_started_at' => $isStarted ? now() : null,
            'dispensing_started_by' => $isStarted ? $this->user->id : null,
            'dispensed_at' => $isDispensed ? now() : null,
            'dispensed_by' => $isDispensed ? $this->user->id : null,
        ])->save();

        if ($isDispensed) {
            $this->packageOf($order);
        }

        return $order;
    }

    /** Without going through the form. */
    protected function packageOf(Order $order): Package
    {
        $number = NumberSequence::next('packages');
        $package = (new Package)->forceFill([
            'package_number' => $number, 'package_code' => "PK-{$number}", 'order_id' => $order->id,
            'barcode' => "TEST-{$number}", 'ready_at' => now(), 'packed_by' => $this->user->id,
        ]);
        $package->save();

        return $package;
    }

    /** @param array<string, mixed> $changes */
    protected function dispensingOrder(array $changes = []): Order
    {
        $order = $this->newOrder($changes);
        $this->act($order, 'start-dispensing')->assertOk();

        return $order->refresh();
    }

    protected function checkAll(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->tick($order, $item->id)->assertOk();
        }
    }

    protected function tick(Order $order, string $itemId, bool $isChecked = true, ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->put(self::URL."/{$order->id}/checks", ['item_id' => $itemId, 'is_checked' => $isChecked]);
    }

    protected function act(Order $order, string $action, ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::URL."/{$order->id}/{$action}");
    }

    /**
     * A decided request, without going through the emails.
     *
     * @param  list<Medicine>  $approved
     * @param  list<Medicine>  $rejected
     */
    protected function gpRequest(array $approved, array $rejected = [], ?Patient $patient = null, ?RequestStatus $status = null): GpRequest
    {
        $status ??= $rejected === [] ? RequestStatus::Approved : RequestStatus::PartlyApproved;
        $rows = array_map(fn (Medicine $medicine) => [
            'medicine_id' => $medicine->id, 'medicine_name' => $medicine->name, 'strength' => $medicine->strength,
            'medicine_key' => $medicine->nameKey(), 'quantity' => 30, 'quantity_unit' => $medicine->unit,
            'decision' => in_array($medicine, $rejected, true) ? ItemDecision::Rejected : ItemDecision::Approved,
            'rejection_reason' => in_array($medicine, $rejected, true) ? 'Review needed' : null,
        ], [...$approved, ...$rejected]);

        return DB::transaction(function () use ($rows, $patient, $status): GpRequest {
            $number = NumberSequence::next('gp_requests');

            return app(GpRequestRepository::class)->create([
                'code_number' => $number, 'request_code' => sprintf('GPR-%04d', $number), 'patient_id' => ($patient ?? $this->patient)->id,
                'source' => 'website', 'status' => $status, 'gp_surgery_id' => $this->surgery->id, 'send_method' => 'gp_portal',
                'sent_on' => '2026-12-18', 'reply_date' => '2026-12-19', 'reply_channel' => 'phone', 'decided_by' => $this->user->id,
                'requested_at' => now(), 'created_by' => $this->user->id,
            ], $rows);
        });
    }

    /** @param array<string, mixed> $filters */
    protected function search(array $filters = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::URL.'/search', $filters)->assertOk();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    protected function codesFound(array $filters = []): array
    {
        return $this->search($filters)->json('data.orders.*.order_code');
    }
}
