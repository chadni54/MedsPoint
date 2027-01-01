<?php

namespace Tests\Feature\Orders;

use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderEvent;
use App\Domains\Orders\Repositories\OrderRepository;
use App\Domains\Patients\Models\GpSurgery;
use PHPUnit\Framework\Attributes\TestWith;

class EnterOrderTest extends OrdersTestCase
{
    /** OR-13, OR-19, OR-20, OR-26, OR-27, OR-29 */
    public function test_saves_a_new_prescription_from_the_gp(): void
    {
        $id = $this->browser->post(self::URL, $this->form([
            'rxweb_order_ref' => ' rx-ord-7799 ',
            'note' => '  Patient   calls ',
            'items' => [$this->item($this->amlodipine), $this->item($this->ramipril, 60, ['days_of_supply' => 28])],
        ]))
            ->assertCreated()
            ->assertJsonPath('message', 'Order ORD-1001 saved for Ann Example')
            ->assertJsonPath('data.order.status', 'received')
            ->json('data.order.id');

        $this->browser->get(self::URL."/{$id}")
            ->assertOk()
            ->assertJsonPath('data.order.rxweb_order_ref', 'RX-ORD-7799')
            ->assertJsonPath('data.order.source', 'new_from_gp')
            ->assertJsonPath('data.order.gp.full_name', 'Dr. Test Example')
            ->assertJsonPath('data.order.gp_request', null)
            ->assertJsonPath('data.order.note', 'Patient calls')
            ->assertJsonPath('data.order.patient.nhs_number', '9990000018')
            ->assertJsonPath('data.order.items.*.label', ['Amlodipine 5 mg', 'Ramipril 5 mg'])
            ->assertJsonPath('data.order.items.*.quantity_label', ['30 tablets', '60 capsules'])
            ->assertJsonPath('data.order.items.*.ends_on', ['2027-01-21', '2027-01-19'])
            ->assertJsonPath('data.order.items.*.in_stock', [420, 260])
            ->assertJsonPath('data.order.shortages', [])
            ->assertJsonPath('data.order.events', [
                ['event' => 'received', 'done_by' => $this->user->full_name, 'created_at' => '2026-12-22T11:15:00+00:00'],
            ]);
        $this->assertSame('ORD-1002', $this->newOrder()->order_code);
    }

    /** OR-12 to OR-15: the way decides the fields. */
    public function test_each_way_refuses_the_fields_of_the_others(): void
    {
        $request = $this->gpRequest([$this->amlodipine]);
        $gp = ['gp_surgery_id' => $this->surgery->id, 'gp_id' => $this->surgery->gps->first()->id];
        $cases = [
            'entry_way' => [$this->form(['entry_way' => 'fax']), $this->form(['entry_way' => ['x']])],
            'gp_request_id' => [
                $this->form(['gp_request_id' => $request->id]),
                $this->repeatForm(['gp_request_id' => $request->id]),
                $this->medspointForm($request, ['gp_request_id' => null]),
            ],
            'gp_surgery_id' => [
                $this->form(['gp_surgery_id' => null]), $this->form(['gp_id' => null]), $this->repeatForm($gp), $this->medspointForm($request, $gp),
            ],
            'source' => [
                $this->form(['source' => 'nhs_app']), $this->repeatForm(['source' => 'website']), $this->repeatForm(['source' => null]),
                $this->medspointForm($request, ['source' => 'nhs_app']),
            ],
        ];

        foreach ($cases as $field => $forms) {
            foreach ($forms as $index => $form) {
                $errors = $this->browser->post(self::URL, $form)->assertUnprocessable()->json('errors');
                $this->assertArrayHasKey($field, $errors, "{$field} {$index}");
            }
        }
        $this->assertDatabaseCount('orders', 0);
    }

    /** OR-14, OR-24 */
    public function test_an_erd_batch_never_sets_a_reminder(): void
    {
        $this->browser->post(self::URL, $this->repeatForm(['source' => 'erd_batch', 'prescription_type' => 'erd', 'set_reminder' => true]))->assertCreated();
        $this->browser->post(self::URL, $this->repeatForm())->assertCreated();
        $this->assertSame([false, true], Order::query()->orderBy('order_number')->get()->pluck('set_reminder')->all());

        // "eRD batch" and the type eRD always go together.
        foreach ([['source' => 'erd_batch'], ['prescription_type' => 'erd']] as $wrong) {
            $this->browser->post(self::URL, $this->repeatForm($wrong))->assertUnprocessable()->assertJsonValidationErrorFor('prescription_type');
        }
        $this->browser->post(self::URL, $this->form(['prescription_type' => 'erd']))->assertUnprocessable();
    }

    /** A surgery without a GP is enough. One of another surgery is not. */
    public function test_the_gp_must_belong_to_the_surgery(): void
    {
        $withoutGp = GpSurgery::factory()->create();
        $other = GpSurgery::factory()->withGp()->create();
        $inactive = GpSurgery::factory()->inactive()->create();

        $this->browser->post(self::URL, $this->form(['gp_surgery_id' => $withoutGp->id, 'gp_id' => null]))->assertCreated();
        $this->browser->post(self::URL, $this->form(['gp_id' => $other->gps->first()->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.gp_surgery_id', ['Select the GP.']);
        $this->browser->post(self::URL, $this->form(['gp_surgery_id' => $inactive->id, 'gp_id' => null]))->assertUnprocessable();
    }

    /** Screen 63, OR-21: all errors at once, and nothing is saved. */
    public function test_a_used_reference_and_a_wrong_quantity_show_together(): void
    {
        $first = $this->newOrder(['rxweb_order_ref' => 'RX-ORD-7802']);

        $this->browser->post(self::URL, $this->form([
            'rxweb_order_ref' => 'rx-ord-7802',
            'items' => [$this->item($this->amlodipine, 0), $this->item($this->ramipril)],
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'RXWEB_REF_USED')
            ->assertJsonPath('errors.rxweb_order_ref', ['Already used in ORD-1001, Ann Example'])
            ->assertJsonPath('errors.used_in', ['id' => $first->id, 'order_code' => 'ORD-1001'])
            ->assertJsonPath('errors', fn (array $errors) => $errors['items.0.quantity'] === ['Amlodipine 5 mg: enter a quantity of 1 or more']);
        $this->assertDatabaseCount('orders', 1);
    }

    /** OR-21: two people save at the same moment, so the check before saving finds nothing. */
    public function test_the_unique_index_decides_and_is_not_a_server_error(): void
    {
        $this->newOrder(['rxweb_order_ref' => 'RX-ORD-7802']);
        $this->app->bind(OrderRepository::class, fn () => new class extends OrderRepository
        {
            private static int $calls = 0;

            public function findByReference(string $reference, ?string $exceptId): ?Order
            {
                return self::$calls++ === 0 ? null : parent::findByReference($reference, $exceptId);
            }
        });

        $this->browser->post(self::URL, $this->form(['rxweb_order_ref' => 'RX-ORD-7802']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.rxweb_order_ref', ['Already used in ORD-1001, Ann Example']);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        // The number was given back.
        $this->assertSame('ORD-1002', $this->newOrder()->order_code);
    }

    /** OR-15, OR-16 */
    public function test_an_order_through_medspoint_has_only_approved_medicines(): void
    {
        $request = $this->gpRequest([$this->amlodipine], [$this->ramipril]);
        $this->browser->get(self::URL."/approved-gp-requests/{$this->patient->id}")
            ->assertOk()
            ->assertJsonPath('data.gp_requests.0.request_code', 'GPR-0001')
            ->assertJsonPath('data.gp_requests.0.approved_on', '2026-12-19')
            ->assertJsonPath('data.gp_requests.0.source', 'website')
            ->assertJsonPath('data.gp_requests.0.items.*.medicine_name', ['Amlodipine']);

        $this->browser->post(self::URL, $this->medspointForm($request, ['items' => [$this->item($this->amlodipine), $this->item($this->ramipril)]]))
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['items.1.medicine_id' => ['Ramipril 5 mg was not approved in GPR-0001. Remove it, or enter a separate order.']]);

        // The GP can prescribe another quantity.
        $id = $this->browser->post(self::URL, $this->medspointForm($request, ['items' => [$this->item($this->amlodipine, 56)]]))->assertCreated()->json('data.order.id');
        $this->browser->get(self::URL."/{$id}")->assertJsonPath('data.order.gp_request.request_code', 'GPR-0001');

        // One order for each request.
        $this->browser->post(self::URL, $this->medspointForm($request))
            ->assertUnprocessable()
            ->assertJsonPath('errors.gp_request_id', ['There is already an order for GPR-0001.']);
        $choices = self::URL."/approved-gp-requests/{$this->patient->id}";
        $this->browser->get($choices)->assertJsonPath('data.gp_requests', []);
        $this->browser->get("{$choices}?order_id={$id}")->assertJsonPath('data.gp_requests.0.request_code', 'GPR-0001');
    }

    #[TestWith([RequestStatus::Pending])]
    #[TestWith([RequestStatus::Sent])]
    #[TestWith([RequestStatus::Rejected])]
    public function test_a_request_that_is_not_approved_is_refused(RequestStatus $status): void
    {
        $request = $this->gpRequest([$this->amlodipine], status: $status);

        $this->browser->post(self::URL, $this->medspointForm($request))
            ->assertUnprocessable()
            ->assertJsonPath('errors.gp_request_id', ['Select the approved GP request.']);
        $this->browser->get(self::URL."/approved-gp-requests/{$this->patient->id}")->assertJsonPath('data.gp_requests', []);
    }

    /** OR-15 */
    public function test_a_request_of_another_patient_is_refused_unless_the_records_are_linked(): void
    {
        $other = $this->newPatient();
        $request = $this->gpRequest([$this->amlodipine], patient: $other);

        $this->browser->post(self::URL, $this->medspointForm($request))->assertUnprocessable()->assertJsonValidationErrorFor('gp_request_id');

        $other->forceFill(['linked_to_patient_id' => $this->patient->id])->save();
        $this->browser->post(self::URL, $this->medspointForm($request))->assertCreated();
    }

    /** GP-45: the decision stays once it was used. */
    public function test_the_decision_of_a_used_request_cannot_be_corrected(): void
    {
        $request = $this->gpRequest([$this->amlodipine]);
        $this->browser->post(self::URL, $this->medspointForm($request))->assertCreated();

        $this->browser->put("/api/v1/gp-requests/{$request->id}/decision", [
            'version' => $request->refresh()->version, 'reply_date' => '2026-12-20', 'reply_channel' => 'phone',
            'items' => [['id' => $request->items->sole()->id, 'decision' => 'rejected', 'reason' => 'x']],
        ])->assertConflict()->assertJsonPath('code', 'ORDER_ENTERED');
        $this->browser->get("/api/v1/gp-requests/{$request->id}")->assertJsonPath('data.gp_request.order.order_code', 'ORD-1001');
    }

    /** OR-18, OR-52 */
    public function test_an_inactive_patient_is_refused_and_a_linked_one_uses_the_main_record(): void
    {
        $inactive = $this->newPatient(['status' => 'inactive']);
        $this->browser->post(self::URL, $this->form(['patient_id' => $inactive->id]))
            ->assertConflict()
            ->assertJsonPath('code', 'PATIENT_INACTIVE');
        $this->assertDatabaseCount('orders', 0);

        $linked = $this->newPatient(['linked_to_patient_id' => $this->patient->id]);
        $this->assertSame($this->patient->id, $this->newOrder(['patient_id' => $linked->id])->patient_id);
    }

    public function test_wrong_input_is_refused(): void
    {
        $row = $this->item($this->amlodipine);
        $inactive = Medicine::factory()->inactive()->create();
        $cases = [
            'patient_id' => [null, 'x', ['x']],
            'rxweb_order_ref' => [null, '  ', str_repeat('a', 31), ['x']],
            'prescription_date' => [null, 'x', '22/12/2026', '2026-12-23', '0022-12-22', ['x']],
            'prescription_type' => [null, 'weekly', ['x']],
            'set_reminder' => [null, 'x'],
            'note' => [str_repeat('a', 501), 'NHS 999 000 0018', ['x']],
            'items' => [null, [], 'x', ['a' => $row], array_fill(0, 51, $row)],
            'items.0' => [['x'], [[...$row, 'ends_on' => '2030-01-01']]],
            'items.0.medicine_id' => [
                [[...$row, 'medicine_id' => null]], [[...$row, 'medicine_id' => '019b7400-0000-7000-8000-000000000000']],
                [[...$row, 'medicine_id' => ['x']]], [$this->item($inactive)],
            ],
            'items.1.medicine_id' => [[$row, $row]],
            'items.0.quantity' => [[[...$row, 'quantity' => null]], [[...$row, 'quantity' => 1.5]], [[...$row, 'quantity' => -1]], [[...$row, 'quantity' => 10001]]],
            'items.0.days_of_supply' => [[[...$row, 'days_of_supply' => 0]], [[...$row, 'days_of_supply' => 367]]],
            'items.0.start_date' => [[[...$row, 'start_date' => '2026-02-30']], [[...$row, 'start_date' => null]], [[...$row, 'start_date' => '9999-12-31']]],
        ];

        foreach ($cases as $field => $values) {
            foreach ($values as $value) {
                $response = $this->browser->post(self::URL, $this->form([explode('.', $field)[0] => $value]))->assertUnprocessable();
                $this->assertArrayHasKey($field, $response->json('errors'), $field.json_encode($value));
            }
        }
        $this->browser->post(self::URL, [])->assertUnprocessable()->assertJsonPath('errors.entry_way', ['Choose how this order came.']);
        $this->assertDatabaseCount('orders', 0);
    }

    /** What the server decides is never taken from the input. */
    public function test_protected_fields_are_ignored(): void
    {
        $order = $this->newOrder([
            'status' => 'delivered', 'order_code' => 'ORD-1', 'order_number' => 1, 'version' => 9, 'dispensed_at' => '2026-01-01 00:00:00',
            'created_by' => $this->patient->created_by,
        ]);

        $this->assertSame(['received', 'ORD-1001', 1, null, $this->user->id], [
            $order->status->value, $order->order_code, $order->version, $order->dispensed_at, $order->created_by,
        ]);
    }

    /** "Today" is the date in the UK: in summer that is a day later than UTC after 23:00. */
    public function test_the_prescription_date_uses_the_uk_date(): void
    {
        $this->travelTo('2027-06-30 23:30:00');
        [, $this->browser] = $this->signIn('pharmacy_staff');

        $this->newOrder(['prescription_date' => '2027-07-01']);
        $this->browser->post(self::URL, $this->form(['prescription_date' => '2027-07-02']))->assertUnprocessable();
    }

    /** OR-21, OR-28, OR-34, OR-49 */
    public function test_edits_an_order_until_dispensing_starts(): void
    {
        $order = $this->newOrder();
        $form = $this->form([
            'rxweb_order_ref' => $order->rxweb_order_ref, 'version' => 1, 'note' => 'New note',
            'items' => [$this->item($this->ramipril), $this->item($this->amlodipine)],
        ]);

        $this->browser->patch(self::URL."/{$order->id}", $form)->assertOk()->assertJsonPath('data.order.version', 2);
        $this->assertSame(['Ramipril', 'Amlodipine'], $order->refresh()->items->pluck('medicine_name')->all());
        $details = OrderEvent::query()->where('event', 'edited')->sole()->details;
        $this->assertSame([null, 'New note'], $details['note']);
        $this->assertSame(['Amlodipine 5 mg, 30 tablets, 30 days from 2026-12-23'], $details['items'][0]);

        // Somebody who still sees the old version.
        $this->browser->patch(self::URL."/{$order->id}", $form)->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        // Nothing changed, so nothing is written.
        $this->browser->patch(self::URL."/{$order->id}", [...$form, 'version' => 2])->assertOk()->assertJsonPath('data.order.version', 2);

        // The reference of another order.
        $other = $this->newOrder();
        $this->browser->patch(self::URL."/{$order->id}", [...$form, 'version' => 2, 'rxweb_order_ref' => $other->rxweb_order_ref])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'RXWEB_REF_USED');

        $this->act($order, 'start-dispensing')->assertOk();
        $this->browser->patch(self::URL."/{$order->id}", [...$form, 'version' => 3])->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }

    public function test_an_edit_can_change_the_way_and_the_patient(): void
    {
        $request = $this->gpRequest([$this->amlodipine]);
        $order = $this->newOrder();
        $url = self::URL."/{$order->id}";

        $this->browser->patch($url, $this->medspointForm($request, ['version' => 1]))->assertOk();
        $this->assertSame([null, null, $request->id], [$order->refresh()->gp_surgery_id, $order->gp_id, $order->gp_request_id]);
        // Its own request does not count as used.
        $this->browser->patch($url, $this->medspointForm($request, ['version' => 2, 'note' => 'x']))->assertOk();

        $other = $this->newPatient();
        $this->browser->patch($url, $this->form(['version' => 3, 'patient_id' => $other->id]))->assertOk();
        $this->assertSame([$other->id, null], [$order->refresh()->patient_id, $order->gp_request_id]);

        $inactive = $this->newPatient(['status' => 'inactive']);
        $this->browser->patch($url, $this->form(['version' => 4, 'patient_id' => $inactive->id]))->assertConflict();
        // Its own patient became inactive: a mistake can still be corrected.
        $other->forceFill(['status' => 'inactive'])->save();
        $this->browser->patch($url, $this->form(['version' => 4, 'patient_id' => $other->id, 'note' => 'y']))->assertOk();
    }

    /** Old orders keep their words, also when they are edited. */
    public function test_a_renamed_or_inactive_medicine_stays_on_the_order(): void
    {
        $order = $this->newOrder();
        $this->amlodipine->forceFill(['name' => 'Renamed', 'is_active' => false])->save();

        $this->browser->patch(self::URL."/{$order->id}", $this->form(['version' => 1, 'items' => [$this->item($this->amlodipine, 60)]]))->assertOk();
        $this->assertSame('Amlodipine', $order->refresh()->items->sole()->medicine_name);
        $this->browser->post(self::URL, $this->form())->assertUnprocessable()->assertJsonValidationErrorFor('items.0.medicine_id');
    }

    /** MED-11, 19: staff must see which product to take, also after the list changed. */
    public function test_an_order_keeps_the_product_name_and_form(): void
    {
        $this->amlodipine->forceFill(['product_name' => 'Istin', 'dosage_form' => 'tablet'])->save();
        $order = $this->newOrder();
        $this->amlodipine->forceFill(['product_name' => 'Other'])->save();

        $this->browser->patch(self::URL."/{$order->id}", $this->form(['version' => 1, 'items' => [$this->item($this->amlodipine, 60)]]))->assertOk();
        $this->browser->get(self::URL."/{$order->id}")
            ->assertJsonPath('data.order.items.0.label', 'Amlodipine 5 mg (Istin, tablet)')
            ->assertJsonPath('data.order.items.0.product_name', 'Istin')
            ->assertJsonPath('data.order.items.0.dosage_form', 'tablet');
    }

    /** GP-20, GP-47: the GP requests module reads the end dates here. */
    public function test_a_gp_request_knows_when_the_last_supply_ends(): void
    {
        $this->newOrder(['items' => [$this->item($this->amlodipine, 30, ['start_date' => '2026-11-01'])]]);
        $this->newOrder();
        $this->orderIn('failed', ['items' => [$this->item($this->amlodipine, 30, ['start_date' => '2027-05-01'])]]);

        $id = $this->browser->post('/api/v1/gp-requests', [
            'patient_id' => $this->patient->id, 'gp_surgery_id' => $this->surgery->id,
            'items' => [['medicine_id' => $this->amlodipine->id, 'quantity' => 30], ['medicine_id' => $this->ramipril->id, 'quantity' => 30]],
        ])->assertCreated()->json('data.gp_requests.0.id');

        $this->browser->get("/api/v1/gp-requests/{$id}")
            ->assertJsonPath('data.gp_request.items.0.due_date', '2027-01-21')
            ->assertJsonPath('data.gp_request.items.1.due_date', null)
            ->assertJsonPath('data.gp_request.send_from', '2027-01-12')
            ->assertJsonPath('data.gp_request.is_too_early', true);
    }
}
