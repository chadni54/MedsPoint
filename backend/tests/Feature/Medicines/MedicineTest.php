<?php

namespace Tests\Feature\Medicines;

use App\Domains\Medicines\Enums\DosageForm;
use App\Domains\Medicines\Enums\MedicineEventType;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Models\MedicineEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

class MedicineTest extends TestCase
{
    use RefreshDatabase;

    private Browser $browser;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->browser = new Browser($this);
        // C1: the wireframes show pharmacy staff.
        $this->user = User::factory()->pharmacyStaff()->create();
        $this->browser->login($this->user->email)->assertOk();
    }

    /** @param array<string, mixed> $changes */
    private function form(array $changes = []): array
    {
        return [
            'name' => 'Omeprazole', 'product_name' => 'Omeprazole 20 mg capsules', 'strength' => '20 mg',
            'dosage_form' => 'capsule', 'unit' => 'capsules', 'pack_size' => 28, ...$changes,
        ];
    }

    /** @param array<string, mixed> $changes */
    private function add(array $changes = []): TestResponse
    {
        return $this->browser->post('/api/v1/medicines', $this->form($changes));
    }

    /** MED-06, 24, 25 */
    public function test_adds_edits_and_lists_medicines(): void
    {
        $id = $this->add(['name' => ' Omeprazole ', 'strength' => '20  mg', 'dmd_code' => ' 39720311000001101 '])
            ->assertCreated()
            ->assertJsonPath('data.medicine.name', 'Omeprazole')
            ->assertJsonPath('data.medicine.strength', '20 mg')
            ->assertJsonPath('data.medicine.dmd_code', '39720311000001101')
            ->assertJsonPath('data.medicine.is_active', true)
            ->json('data.medicine.id');
        $this->add(['name' => 'Aspirin', 'product_name' => 'Aspirin 75 mg tablets', 'dosage_form' => 'tablet', 'unit' => 'tablets'])->assertCreated();

        $this->browser->patch("/api/v1/medicines/{$id}", ['is_active' => false])->assertOk();
        $this->browser->get('/api/v1/medicines')
            ->assertJsonPath('data.medicines.*.name', ['Aspirin', 'Omeprazole'])
            ->assertJsonPath('data.medicines.1.is_active', false);
        $this->browser->get("/api/v1/medicines/{$id}")->assertOk()
            ->assertJsonPath('data.medicine.added_by', $this->user->full_name)
            ->assertJsonPath('data.medicine.pack_size', 28);
        $old = Medicine::factory()->create();
        $this->browser->get("/api/v1/medicines/{$old->id}")->assertOk()->assertJsonPath('data.medicine.added_by', null);
        $this->browser->get('/api/v1/medicines/'.Str::uuid())->assertNotFound();
    }

    public function test_the_same_medicine_is_refused(): void
    {
        $this->add()->assertCreated();
        $this->add(['name' => 'omeprazole', 'strength' => '20mg'])->assertUnprocessable()
            ->assertJsonPath('errors.name', ['This medicine is already in the list.']);
        $this->add(['dosage_form' => 'tablet', 'unit' => 'tablets'])->assertCreated();
        // MED-10: another pack size is another box on the shelf.
        $this->add(['pack_size' => 56])->assertCreated();
    }

    /** Each form that chooses a medicine is enough, and nothing else is. */
    public function test_the_list_needs_one_of_three_permissions(): void
    {
        foreach (['gp_requests.view' => 200, 'orders.edit' => 200, 'medicines.view' => 200, 'patients.view' => 403] as $code => $status) {
            DB::table('user_type_permissions')->where('user_type', 'dispatcher')->delete();
            DB::table('user_type_permissions')->insert(['user_type' => 'dispatcher', 'permission_code' => $code]);
            $browser = new Browser($this);
            $browser->login(User::factory()->dispatcher()->create()->email)->assertOk();
            $browser->get('/api/v1/medicines')->assertStatus($status);
            // MED-18: choosing is not managing.
            $browser->post('/api/v1/medicines', $this->form())->assertForbidden();
            $browser->patch('/api/v1/medicines/'.Str::uuid())->assertForbidden();
            $browser->get('/api/v1/medicines/'.Str::uuid())->assertStatus($code === 'medicines.view' ? 404 : 403);
        }

        (new Browser($this))->get('/api/v1/medicines')->assertUnauthorized();
    }

    /** INV-20, MED-12 */
    public function test_the_unit_and_strength_stay_once_the_medicine_is_used(): void
    {
        $unused = Medicine::factory()->create();
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'packs', 'pack_size' => 28, 'strength' => '9mg'])
            ->assertOk()->assertJsonPath('data.medicine.unit', 'packs')->assertJsonPath('data.medicine.pack_size', 28);

        $url = "/api/v1/inventory/{$unused->id}";
        $this->browser->post("{$url}/stock-in", [
            'quantity' => 5, 'batch_number' => 'A1', 'expires_on' => now()->addYear()->toDateString(), 'happened_on' => '2026-12-22', 'request_id' => (string) Str::uuid(),
        ])->assertOk();
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'tablets', 'strength' => '40 mg'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['unit', 'strength']);
        // The same unit, another spelling and other fields may still be saved.
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'packs', 'strength' => '9 mg', 'pack_size' => 28])
            ->assertOk()->assertJsonPath('data.medicine.strength', '9 mg')
            ->assertJsonPath('data.medicine.stock_quantity', 5);
    }

    /** MED-28 */
    public function test_the_pack_size_stays_while_there_is_stock(): void
    {
        $medicine = Medicine::factory()->withStock(56)->create();
        $url = "/api/v1/medicines/{$medicine->id}";
        $this->browser->patch($url, ['pack_size' => 28])->assertOk();
        $this->browser->patch($url, ['pack_size' => 56])->assertUnprocessable()
            ->assertJsonPath('errors.pack_size', ['The pack size cannot change because this medicine has stock. Add a new medicine instead.']);
        $medicine->batches()->update(['quantity' => 0]);
        $this->browser->patch($url, ['pack_size' => 56])->assertOk();
    }

    /** MED-14 */
    public function test_wrong_input_is_refused(): void
    {
        foreach ([['name' => null], ['name' => ['x']], ['name' => str_repeat('a', 151)], ['strength' => null], ['strength' => ' '], ['strength' => str_repeat('1', 51)], ['strength' => ['x']], ['product_name' => ''], ['product_name' => str_repeat('a', 151)], ['rxweb_product_ref' => str_repeat('1', 51)], ['dmd_code' => '12345'], ['dmd_code' => '39720311x'], ['dmd_code' => str_repeat('1', 19)], ['dosage_form' => null], ['dosage_form' => 'pill'], ['unit' => 'ml'], ['unit' => 'boxes'], ['is_active' => 'x'], ['pack_size' => null], ['pack_size' => 0], ['pack_size' => 'x']] as $wrong) {
            $this->add($wrong)->assertUnprocessable()->assertJsonValidationErrorFor(array_key_first($wrong));
        }

        $this->browser->post('/api/v1/medicines')->assertJsonPath('errors.name.0', 'Enter the medicine name.')
            ->assertJsonPath('errors.product_name.0', 'Enter the product name.')
            ->assertJsonPath('errors.strength.0', 'Enter the strength.')
            ->assertJsonValidationErrors(['dosage_form', 'unit', 'pack_size']);
        $this->assertDatabaseCount('medicines', 0);
    }

    /** MED-07, 10 */
    public function test_products_get_their_own_id(): void
    {
        $id = $this->add(['product_code' => 'MD-9', 'created_by' => null])
            ->assertCreated()->assertJsonPath('data.medicine.product_code', 'MD-3001')->json('data.medicine.id');
        // A refused one leaves no gap.
        $this->add()->assertJsonValidationErrorFor('name');
        $this->add(['product_name' => ' Losec '])
            ->assertCreated()
            ->assertJsonPath('data.medicine.product_code', 'MD-3002')
            ->assertJsonPath('data.medicine.product_name', 'Losec');
        $this->add(['dosage_form' => 'gastro_resistant_capsule'])->assertCreated();

        $this->browser->patch("/api/v1/medicines/{$id}", ['product_code' => 'MD-9', 'is_active' => false])
            ->assertJsonPath('data.medicine.product_code', 'MD-3001')
            ->assertJsonPath('data.medicine.dosage_form', 'capsule');
    }

    /** MED-08, 27 */
    public function test_a_reference_belongs_to_one_medicine(): void
    {
        $id = $this->add(['name' => 'A', 'rxweb_product_ref' => ' rx-p1 ', 'dmd_code' => '1234567'])
            ->assertJsonPath('data.medicine.rxweb_product_ref', 'RX-P1')->json('data.medicine.id');
        $this->add(['name' => 'B', 'rxweb_product_ref' => 'Rx-p1'])->assertUnprocessable()
            ->assertJsonPath('errors', ['rxweb_product_ref' => ['This RXWeb reference is already used for A 20 mg (MD-3001).']]);
        $this->add(['name' => 'B', 'dmd_code' => '1234567'])->assertUnprocessable()
            ->assertJsonPath('errors', ['dmd_code' => ['This dm+d code is already used for A 20 mg (MD-3001).']]);
        $this->browser->patch("/api/v1/medicines/{$id}", ['rxweb_product_ref' => 'rx-p1', 'dmd_code' => '1234567', 'pack_size' => 30])->assertOk();

        foreach (['B', 'C'] as $name) {
            $this->add(['name' => $name, 'rxweb_product_ref' => ' ', 'dmd_code' => ''])
                ->assertCreated()->assertJsonPath('data.medicine.rxweb_product_ref', null)->assertJsonPath('data.medicine.dmd_code', null);
        }

        $this->browser->patch("/api/v1/medicines/{$id}", ['rxweb_product_ref' => null])->assertJsonPath('data.medicine.rxweb_product_ref', null);
    }

    /** MED-09, 13: medicines from before some fields. */
    public function test_a_medicine_with_missing_details(): void
    {
        $old = Medicine::factory()->create(['name' => 'Ramipril', 'strength' => '5 mg']);
        $new = ['name' => 'Ramipril', 'strength' => '5 mg', 'product_name' => 'Ramipril 5 mg tablets', 'dosage_form' => 'tablet', 'unit' => 'tablets'];
        $message = ["This medicine is already in the list as {$old->product_code}, but its details are not complete. Edit that one instead."];

        $this->add($new)->assertUnprocessable()->assertJsonPath('errors.name', $message);

        $url = "/api/v1/medicines/{$old->id}";
        $this->browser->patch($url, ['is_active' => false])->assertOk()->assertJsonPath('data.medicine.dosage_form', null);
        $this->browser->patch($url, ['dosage_form' => 'cream'])->assertUnprocessable()->assertJsonValidationErrorFor('unit');
        $this->browser->patch($url, ['dosage_form' => 'tablet', 'product_name' => 'Ramipril 5 mg tablets'])->assertOk();
        $this->add($new)->assertJsonPath('errors.name', $message);
        $this->browser->patch($url, ['pack_size' => 28])->assertOk();
        $this->add($new)->assertJsonPath('errors.name', ['This medicine is already in the list.']);
    }

    /** MED-19 */
    public function test_the_label_says_nothing_twice(): void
    {
        $label = fn (string $product, ?DosageForm $form) => Medicine::describe('Omeprazole', '20 mg', $product, $form);

        $this->assertSame('Omeprazole 20 mg capsules', $label('Omeprazole 20 mg capsules', DosageForm::Capsule));
        $this->assertSame('Omeprazole 20 mg capsules (gastro-resistant capsule)', $label('Omeprazole 20 mg capsules', DosageForm::GastroResistantCapsule));
        $this->assertSame('Omeprazole 20 mg (Losec 20 mg capsules)', $label('Losec 20 mg capsules', DosageForm::Capsule));
        $this->assertSame('Omeprazole 20 mg (Losec, capsule)', $label('Losec', DosageForm::Capsule));
        $this->assertSame('Omeprazole 20 mg', $label('', null));
    }

    /** MED-07 */
    public function test_the_migrations_number_old_medicines_and_can_be_undone(): void
    {
        $fields = require database_path('migrations/2027_01_01_130000_add_product_fields_to_medicines_table.php');
        $wireframes = require database_path('migrations/2027_01_01_220000_align_medicines_with_the_wireframes.php');
        $medicine = Medicine::factory()->create(['name' => 'Ramipril', 'strength' => '5 mg', 'pack_size' => 28]);

        $wireframes->down();
        $fields->down();
        $this->assertDatabaseHas('medicines', ['id' => $medicine->id, 'unique_key' => 'ramipril|5mg|tablets']);

        $fields->up();
        $this->assertDatabaseHas('medicines', ['id' => $medicine->id, 'product_code' => 'MED-1001']);
        $wireframes->up();
        $saved = $medicine->fresh();
        $this->assertSame('MD-3001', $saved->product_code);
        $this->assertSame($saved->uniqueKey(), $saved->unique_key);
        $this->add()->assertJsonPath('data.medicine.product_code', 'MD-3002');

        // Going back would make these two the same.
        $saved->replicate()->forceFill(['product_code' => 'X', 'pack_size' => 56])->save();
        $this->expectException(\RuntimeException::class);
        $wireframes->down();
    }

    public function test_each_change_keeps_who_made_it_and_the_old_value(): void
    {
        $id = $this->add()->assertCreated()->json('data.medicine.id');
        $editor = User::factory()->administrator()->create();
        $browser = new Browser($this);
        $browser->login($editor->email)->assertOk();

        $browser->patch("/api/v1/medicines/{$id}", ['strength' => '40 mg', 'dosage_form' => 'gastro_resistant_capsule', 'is_active' => false])->assertOk();
        // Neither a save without a change nor a refused one is a change.
        $browser->patch("/api/v1/medicines/{$id}", ['strength' => '40 mg', 'pack_size' => 28])->assertOk();
        $browser->patch("/api/v1/medicines/{$id}", ['unit' => 'ml'])->assertUnprocessable();

        [$added, $edited] = MedicineEvent::query()->orderBy('id')->get()->all();

        $this->assertSame(2, MedicineEvent::query()->count());
        $this->assertSame([MedicineEventType::Added, MedicineEventType::Edited], [$added->event, $edited->event]);
        $this->assertSame([$this->user->id, $editor->id], [$added->done_by, $edited->done_by]);
        $this->assertSame($id, $edited->medicine_id);
        $this->assertSame('Omeprazole', $added->details['name']['new']);
        $this->assertEquals([
            'strength' => ['old' => '20 mg', 'new' => '40 mg'],
            'dosage_form' => ['old' => 'capsule', 'new' => 'gastro_resistant_capsule'],
            'is_active' => ['old' => true, 'new' => false],
        ], $edited->details);
    }
}
