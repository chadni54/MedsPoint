<?php

namespace Tests\Feature\GpRequests;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Domains\GpRequests\Services\SupplyEndDates;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\TestWith;

class CreateAndEditTest extends GpRequestsTestCase
{
    /** GP-14, GP-18 */
    public function test_saves_a_pending_request_with_its_own_code(): void
    {
        $this->browser->post(self::URL, $this->form(['message_to_gp' => '  Please   review ']))
            ->assertCreated()
            ->assertJsonPath('message', 'GP request GPR-0001 saved as Pending')
            ->assertJsonPath('data.gp_requests.0.status', 'pending');
        $second = $this->newRequest();

        $this->assertSame('GPR-0002', $second->request_code);
        $first = GpRequest::query()->where('request_code', 'GPR-0001')->sole();
        $this->browser->get(self::URL."/{$first->id}")
            ->assertOk()
            ->assertJsonPath('data.gp_request.patient.nhs_number', '9990000018')
            ->assertJsonPath('data.gp_request.gp_email', 'test.surgery@nhs.net')
            ->assertJsonPath('data.gp_request.message_to_gp', 'Please review')
            ->assertJsonPath('data.gp_request.items.0.label', 'Omeprazole 20 mg')
            ->assertJsonPath('data.gp_request.items.0.quantity_label', '28 capsules')
            ->assertJsonPath('data.gp_request.items.0.decision', 'waiting')
            ->assertJsonPath('data.gp_request.created_by', $this->user->full_name);
        $this->assertDatabaseHas('gp_request_events', ['gp_request_id' => $first->id, 'event' => 'created', 'done_by' => $this->user->id]);
    }

    /** MED-20 */
    public function test_a_brand_and_its_generic_are_the_same_medicine(): void
    {
        $brand = Medicine::factory()->create(['name' => 'Omeprazole', 'strength' => '20 mg', 'product_name' => 'Losec', 'unit' => 'capsules']);

        $this->browser->post(self::URL, $this->form(['items' => [$this->item($this->medicine), $this->item($brand)]]))
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['items.1.medicine_id' => ['Omeprazole 20 mg is added twice. Remove one row.']]);
    }

    /** GP-18 */
    public function test_a_draft_may_miss_the_source_but_a_request_to_send_may_not(): void
    {
        $draft = $this->newRequest(['source' => null, 'send_method' => null]);
        $this->assertNull($draft->source);
        $other = Medicine::factory()->create(['name' => 'Folic acid', 'strength' => '5 mg']);

        $this->browser->post(self::URL, $this->form([
            'for_sending' => true,
            'source' => null,
            'gp_email' => 'gp@example',
            'items' => [
                $this->item($this->medicine),
                ['medicine_id' => $this->medicine->id, 'quantity' => null],
                $this->item($other),
            ],
        ]))->assertUnprocessable()->assertJsonPath('errors', [
            'source' => ['Choose where the order came from.'],
            'gp_email' => ['Enter a valid email address.'],
            'items.1.quantity' => ['Enter a quantity for each medicine.'],
            'items.1.medicine_id' => ['Omeprazole 20 mg is added twice. Remove one row.'],
        ]);
        $this->assertDatabaseCount('gp_requests', 1);
    }

    #[TestWith(['gp@fakenhs.net'])]
    #[TestWith(['gp@example.com'])]
    #[TestWith(['gp@nhs.net.example.com'])]
    #[TestWith(['gp@trust.nhs.net'])]
    #[TestWith(['"a@nhs.net"@example.com'])]
    public function test_only_nhs_net_addresses_are_accepted(string $address): void
    {
        $this->browser->post(self::URL, $this->form(['gp_email' => $address]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.gp_email', ['Enter an nhs.net address. Patient details can only be sent there.']);
    }

    public function test_wrong_input_is_refused(): void
    {
        $id = $this->medicine->id;
        $cases = [
            'items' => [[], null, 'x', ['a' => $this->item($this->medicine)], array_fill(0, 51, $this->item($this->medicine))],
            'items.0.quantity' => array_map(fn ($quantity) => [['medicine_id' => $id, 'quantity' => $quantity]], [0, -1, 1.5, 'x', [], 10001]),
            'items.0.medicine_id' => array_map(
                fn ($medicineId) => [['medicine_id' => $medicineId, 'quantity' => 1]],
                [null, 'x', [], '019b7400-0000-7000-8000-000000000000', Medicine::factory()->inactive()->create()->id],
            ),
            'items.0' => [['x'], [[...$this->item($this->medicine), 'decision' => 'approved']]],
            'source' => ['fax', ['website']],
            'gp_surgery_id' => [null, 'x', '019b7400-0000-7000-8000-000000000000', GpSurgery::factory()->inactive()->create()->id],
            'gp_id' => ['x', GpSurgery::factory()->withGp()->create()->gps->first()->id],
            'message_to_gp' => [str_repeat('a', 501), ['x']],
            'patient_id' => [null, 'x', ['x']],
        ];

        foreach ($cases as $field => $values) {
            foreach ($values as $value) {
                $input = $this->form([explode('.', $field)[0] => $value]);
                $this->browser->post(self::URL, $input)->assertUnprocessable()->assertJsonStructure(['errors' => []]);
                $this->assertArrayHasKey($field, $this->browser->post(self::URL, $input)->json('errors'), json_encode($value));
            }
            $this->travel(1)->minutes();
        }

        $this->browser->post(self::URL, $this->form(['patient_id' => '019b7400-0000-7000-8000-000000000000']))->assertNotFound();
        $this->assertDatabaseCount('gp_requests', 0);
    }

    /** The server decides these. */
    public function test_extra_fields_are_ignored(): void
    {
        $request = $this->newRequest([
            'status' => 'approved', 'request_code' => 'GPR-9999', 'created_by' => 'x', 'decided_by' => $this->user->id, 'sent_on' => '2026-01-01',
        ]);
        $this->browser->patch(self::URL."/{$request->id}", ['version' => 1, 'source' => 'reminder', 'status' => 'sent', 'patient_id' => 'x'])->assertOk();

        $request->refresh();
        $this->assertSame(['pending', 'GPR-0001', null, $this->patient->id], [
            $request->status->value, $request->request_code, $request->decided_by, $request->patient_id,
        ]);
    }

    /** Other people see notes, and may not see the full number. */
    public function test_an_nhs_number_in_a_note_is_refused(): void
    {
        foreach (['Number 999 000 0018', '9990000018', '999.000.0018', '999–000–0018', "999\u{A0}000\u{A0}0018"] as $note) {
            $this->browser->post(self::URL, $this->form(['message_to_gp' => $note]))->assertJsonValidationErrorFor('message_to_gp');
        }

        $this->browser->post(self::URL, $this->form(['message_to_gp' => 'Call 07700 900123 or 0161 496 0000']))->assertCreated();
    }

    /** Only a form that is not JSON can hold such text. The database would refuse it. */
    public function test_a_note_with_broken_characters_is_refused(): void
    {
        $validator = Validator::make(['note' => "a\xFFb"], ['note' => [new NoNhsNumber]]);

        $this->assertSame('This text cannot be read. Type it again.', $validator->errors()->first('note'));
    }

    /** GP-11, GP-12 */
    public function test_erd_and_inactive_patients_are_refused(): void
    {
        foreach (['PATIENT_ERD' => ['prescription_type' => 'erd'], 'PATIENT_INACTIVE' => ['status' => 'inactive']] as $code => $attributes) {
            $patient = $this->newPatient($attributes);
            $this->browser->post(self::URL, $this->form(['patient_id' => $patient->id]))->assertConflict()->assertJsonPath('code', $code);
        }

        $this->assertDatabaseCount('gp_requests', 0);
    }

    public function test_a_linked_record_saves_on_its_main_record(): void
    {
        $linked = $this->newPatient(['linked_to_patient_id' => $this->patient->id]);

        $this->assertSame($this->patient->id, $this->newRequest(['patient_id' => $linked->id])->patient_id);
    }

    /** GP-16 */
    public function test_warns_about_a_medicine_that_is_already_requested(): void
    {
        $open = $this->newRequest();
        $response = $this->browser->post(self::URL, $this->form())->assertConflict()
            ->assertJsonPath('code', 'MEDICINE_ALREADY_REQUESTED')
            ->assertJsonPath('message', 'GPR-0001 already asks for this medicine. Open it, or continue.');
        $this->assertSame([['id' => $open->id, 'request_code' => 'GPR-0001']], $response->json('errors.open_requests'));

        // Another patient, another medicine and a decided request are no reason to warn.
        $this->browser->post(self::URL, $this->form(['patient_id' => $this->newPatient()->id]))->assertCreated();
        $folicAcid = Medicine::factory()->create();
        $second = $this->browser->post(self::URL, $this->form(['items' => [$this->item($folicAcid)]]))->assertCreated()->json('data.gp_requests.0');

        // Adding it to a request that is already open warns too.
        $change = ['version' => 1, 'items' => [$this->item($folicAcid), $this->item($this->medicine)]];
        $this->browser->patch(self::URL."/{$second['id']}", $change)->assertConflict()->assertJsonPath('code', 'MEDICINE_ALREADY_REQUESTED');
        $this->browser->patch(self::URL."/{$second['id']}", [...$change, 'allow_repeats' => true])->assertOk();

        $this->browser->post(self::URL, $this->form(['allow_repeats' => true]))->assertCreated();
    }

    /** GP-17, GP-46 */
    public function test_edits_a_pending_request(): void
    {
        $request = $this->newRequest();
        $url = self::URL."/{$request->id}";
        $folicAcid = Medicine::factory()->create(['name' => 'Folic acid', 'strength' => '5 mg']);

        $this->browser->patch($url, ['version' => 1, 'source' => 'reminder', 'items' => [$this->item($folicAcid, 1), $this->item($this->medicine, 56)]])
            ->assertOk()
            ->assertJsonPath('data.gp_request.version', 2);
        $this->assertSame(
            ['Folic acid 5 mg, 1 tablet', 'Omeprazole 20 mg, 56 capsules'],
            $request->refresh()->items->map(fn ($item) => "{$item->label()}, {$item->quantityLabel()}")->all(),
        );

        // No change, no new version. An old version is refused.
        $this->browser->patch($url, ['version' => 2, 'source' => 'reminder'])->assertOk()->assertJsonPath('data.gp_request.version', 2);
        $this->browser->patch($url, ['version' => 1, 'source' => 'website'])
            ->assertConflict()
            ->assertJsonPath('code', 'VERSION_CONFLICT')
            ->assertJsonPath('message', 'This request was changed by someone else. Reload the page to see the latest details.');
        $this->assertSame('reminder', $request->refresh()->source->value);
        $this->assertDatabaseCount('gp_request_events', 2);
    }

    public function test_a_medicine_that_became_inactive_stays_but_cannot_be_added(): void
    {
        $request = $this->newRequest();
        $this->medicine->forceFill(['name' => 'Renamed', 'is_active' => false])->save();

        $this->browser->patch(self::URL."/{$request->id}", ['version' => 1, 'items' => [$this->item($this->medicine, 5)]])->assertOk();
        $this->assertSame('Omeprazole 20 mg', $request->refresh()->items->sole()->label());
        $this->browser->post(self::URL, $this->form(['allow_repeats' => true]))->assertJsonValidationErrorFor('items.0.medicine_id');
    }

    /** GP-47 to GP-49, with the example of the acceptance test. */
    public function test_medicines_that_end_in_different_weeks_become_separate_requests(): void
    {
        $medicines = Medicine::factory()->count(3)->create();
        $dates = array_combine($medicines->modelKeys(), ['2027-01-22', '2027-01-15', '2027-01-21']);
        $this->app->instance(SupplyEndDates::class, new class($dates) extends SupplyEndDates
        {
            public function __construct(private readonly array $dates) {}

            public function of(Patient $patient, array $medicineIds): array
            {
                return $this->dates;
            }
        });

        $this->browser->post(self::URL, $this->form(['items' => $medicines->map(fn (Medicine $medicine) => $this->item($medicine))->all()]))
            ->assertCreated()
            ->assertJsonPath('message', 'GP requests GPR-0001 and GPR-0002 saved as Pending');

        [$first, $second] = GpRequest::query()->orderBy('code_number')->get()->all();
        $this->assertSame(['2027-01-15', '2027-01-06', 2], [$first->due_date, $first->send_from, $first->items->count()]);
        $this->assertSame(['2027-01-22', '2027-01-13', 1], [$second->due_date, $second->send_from, $second->items->count()]);
    }

    /** GP-44 */
    public function test_copies_the_rejected_medicines_into_a_new_request(): void
    {
        $folicAcid = Medicine::factory()->create(['name' => 'Folic acid', 'strength' => '5 mg']);
        $old = $this->sentRequest(['items' => [$this->item($this->medicine), $this->item($folicAcid)]]);
        $this->act($old, 'copy')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->decide($old, ['Folic acid' => 'Review needed'])->assertOk();

        $copy = GpRequest::query()->findOrFail($this->act($old, 'copy')->assertCreated()->json('data.gp_requests.0.id'));
        $this->assertSame(['pending', $old->id, 'website', null], [
            $copy->status->value, $copy->previous_request_id, $copy->source->value, $copy->sent_on,
        ]);
        $this->assertSame(['Folic acid 5 mg'], $copy->items->map->label()->all());
        $this->assertSame('waiting', $copy->items->sole()->decision->value);
        $this->browser->get(self::URL."/{$old->id}")->assertJsonPath('data.gp_request.copies.0.request_code', $copy->request_code);

        // A second press warns, because the first copy is still open.
        $this->act($old, 'copy')->assertConflict()->assertJsonPath('code', 'MEDICINE_ALREADY_REQUESTED');

        $this->patient->forceFill(['prescription_type' => 'erd'])->save();
        $this->act($old, 'copy', ['allow_repeats' => true])->assertConflict()->assertJsonPath('code', 'PATIENT_ERD');
        $this->patient->forceFill(['prescription_type' => 'repeat', 'status' => 'inactive'])->save();
        $this->act($old, 'copy', ['allow_repeats' => true])->assertConflict()->assertJsonPath('code', 'PATIENT_INACTIVE');
    }
}
