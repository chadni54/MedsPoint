<?php

namespace Tests\Feature\Medicines;

use App\Domains\Medicines\Models\Medicine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Browser;
use Tests\TestCase;

class MedicineTest extends TestCase
{
    use RefreshDatabase;

    private Browser $browser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->browser = new Browser($this);
        $this->browser->login(User::factory()->administrator()->create()->email)->assertOk();
    }

    public function test_adds_edits_and_lists_medicines(): void
    {
        $id = $this->browser->post('/api/v1/medicines', ['name' => ' Omeprazole ', 'strength' => '20  mg', 'dosage_form' => 'capsule', 'unit' => 'capsules'])
            ->assertCreated()
            ->assertJsonPath('data.medicine.name', 'Omeprazole')
            ->assertJsonPath('data.medicine.strength', '20 mg')
            ->assertJsonPath('data.medicine.is_active', true)
            ->json('data.medicine.id');
        $this->browser->post('/api/v1/medicines', ['name' => 'Aspirin inhaler', 'strength' => '', 'dosage_form' => 'inhaler', 'unit' => 'inhalers'])
            ->assertCreated()
            ->assertJsonPath('data.medicine.strength', '');

        $this->browser->patch("/api/v1/medicines/{$id}", ['is_active' => false])->assertOk();
        $this->browser->get('/api/v1/medicines')
            ->assertJsonPath('data.medicines.*.name', ['Aspirin inhaler', 'Omeprazole'])
            ->assertJsonPath('data.medicines.1.is_active', false);
    }

    public function test_the_same_medicine_is_refused(): void
    {
        Medicine::factory()->create(['name' => 'Ramipril', 'strength' => '5 mg', 'dosage_form' => 'tablet', 'unit' => 'tablets']);

        $this->browser->post('/api/v1/medicines', ['name' => 'ramipril', 'strength' => '5mg', 'dosage_form' => 'tablet', 'unit' => 'tablets'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name', ['This medicine is already in the list.']);
        $this->browser->post('/api/v1/medicines', ['name' => 'Ramipril', 'strength' => '5 mg', 'dosage_form' => 'capsule', 'unit' => 'capsules'])->assertCreated();
    }

    /** Each form that chooses a medicine is enough, and nothing else is. */
    public function test_the_list_needs_one_of_three_permissions(): void
    {
        foreach (['gp_requests.view' => 200, 'orders.edit' => 200, 'settings.manage' => 200, 'patients.view' => 403] as $code => $status) {
            DB::table('user_type_permissions')->where('user_type', 'dispatcher')->delete();
            DB::table('user_type_permissions')->insert(['user_type' => 'dispatcher', 'permission_code' => $code]);
            $browser = new Browser($this);
            $browser->login(User::factory()->dispatcher()->create()->email)->assertOk();
            $browser->get('/api/v1/medicines')->assertStatus($status);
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
            'quantity' => 5, 'batch_number' => 'A1', 'expires_on' => now()->addYear()->toDateString(), 'request_id' => (string) Str::uuid(),
        ])->assertOk();
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'tablets', 'strength' => '40 mg'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['unit', 'strength']);
        // The same unit, another spelling and other fields may still be saved.
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'packs', 'strength' => '9 mg', 'pack_size' => null])
            ->assertOk()->assertJsonPath('data.medicine.strength', '9 mg')->assertJsonPath('data.medicine.pack_size', null)
            ->assertJsonPath('data.medicine.stock_quantity', 5);
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach ([['name' => null], ['name' => ['x']], ['name' => str_repeat('a', 151)], ['strength' => str_repeat('1', 51)], ['strength' => ['x']], ['product_name' => str_repeat('a', 151)], ['rxweb_product_ref' => str_repeat('1', 51)], ['dosage_form' => null], ['dosage_form' => 'pill'], ['unit' => 'ml'], ['unit' => 'boxes'], ['is_active' => 'x'], ['pack_size' => 0], ['pack_size' => 'x']] as $wrong) {
            $this->browser->post('/api/v1/medicines', ['name' => 'A', 'strength' => '1 mg', 'dosage_form' => 'tablet', 'unit' => 'tablets', ...$wrong])
                ->assertUnprocessable()
                ->assertJsonValidationErrorFor(array_key_first($wrong));
        }

        $this->assertDatabaseCount('medicines', 0);
    }

    /** MED-07, 10 */
    public function test_products_get_their_own_id(): void
    {
        $generic = ['name' => 'Omeprazole', 'strength' => '20 mg', 'dosage_form' => 'capsule', 'unit' => 'capsules', 'product_code' => 'MED-9'];
        $id = $this->browser->post('/api/v1/medicines', $generic)
            ->assertCreated()->assertJsonPath('data.medicine.product_code', 'MED-1001')->json('data.medicine.id');
        // A refused one leaves no gap.
        $this->browser->post('/api/v1/medicines', $generic)->assertJsonValidationErrorFor('name');
        $this->browser->post('/api/v1/medicines', [...$generic, 'product_name' => ' Losec '])
            ->assertCreated()
            ->assertJsonPath('data.medicine.product_code', 'MED-1002')
            ->assertJsonPath('data.medicine.product_name', 'Losec');
        $this->browser->post('/api/v1/medicines', [...$generic, 'dosage_form' => 'gastro_resistant_capsule'])->assertCreated();

        $this->browser->patch("/api/v1/medicines/{$id}", ['product_code' => 'MED-9', 'is_active' => false])
            ->assertJsonPath('data.medicine.product_code', 'MED-1001')
            ->assertJsonPath('data.medicine.dosage_form', 'capsule');
    }

    /** MED-08 */
    public function test_an_rxweb_reference_belongs_to_one_medicine(): void
    {
        $medicine = ['strength' => '', 'dosage_form' => 'tablet', 'unit' => 'tablets'];
        $id = $this->browser->post('/api/v1/medicines', [...$medicine, 'name' => 'A', 'rxweb_product_ref' => ' rx-p1 '])
            ->assertJsonPath('data.medicine.rxweb_product_ref', 'RX-P1')->json('data.medicine.id');
        $this->browser->post('/api/v1/medicines', [...$medicine, 'name' => 'B', 'rxweb_product_ref' => 'Rx-p1'])
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['rxweb_product_ref' => ['This RXWeb reference is already used for A (MED-1001).']]);
        $this->browser->patch("/api/v1/medicines/{$id}", ['rxweb_product_ref' => 'rx-p1', 'pack_size' => 28])->assertOk();

        foreach (['B', 'C'] as $name) {
            $this->browser->post('/api/v1/medicines', [...$medicine, 'name' => $name, 'rxweb_product_ref' => ' '])
                ->assertCreated()->assertJsonPath('data.medicine.rxweb_product_ref', null);
        }

        $this->browser->patch("/api/v1/medicines/{$id}", ['rxweb_product_ref' => null])->assertJsonPath('data.medicine.rxweb_product_ref', null);
    }

    /** MED-09, 13: medicines from before the dosage form. */
    public function test_a_medicine_without_a_dosage_form(): void
    {
        $old = Medicine::factory()->create(['name' => 'Ramipril', 'strength' => '5 mg']);
        $new = ['name' => 'Ramipril', 'strength' => '5 mg', 'dosage_form' => 'tablet', 'unit' => 'tablets'];

        $this->browser->post('/api/v1/medicines', $new)
            ->assertUnprocessable()
            ->assertJsonPath('errors.name', ['This medicine is already in the list without a dosage form. Edit that one instead.']);

        $url = "/api/v1/medicines/{$old->id}";
        $this->browser->patch($url, ['is_active' => false])->assertOk()->assertJsonPath('data.medicine.dosage_form', null);
        $this->browser->patch($url, ['dosage_form' => 'cream'])->assertUnprocessable()->assertJsonValidationErrorFor('unit');
        $this->browser->patch($url, ['dosage_form' => 'tablet'])->assertOk();
        $this->browser->post('/api/v1/medicines', $new)->assertJsonPath('errors.name', ['This medicine is already in the list.']);
    }

    /** MED-07 */
    public function test_the_migration_numbers_old_medicines_and_can_be_undone(): void
    {
        $migration = require database_path('migrations/2027_01_01_130000_add_product_fields_to_medicines_table.php');
        $medicine = Medicine::factory()->create(['name' => 'Ramipril', 'strength' => '5 mg']);

        $migration->down();
        $this->assertDatabaseHas('medicines', ['id' => $medicine->id, 'unique_key' => 'ramipril|5mg|tablets']);

        $migration->up();
        $saved = $medicine->fresh();
        $this->assertSame('MED-1001', $saved->product_code);
        $this->assertSame($saved->uniqueKey(), $saved->unique_key);
        $this->browser->post('/api/v1/medicines', ['name' => 'B', 'dosage_form' => 'tablet', 'unit' => 'tablets'])
            ->assertJsonPath('data.medicine.product_code', 'MED-1002');

        // Going back would make these two the same.
        $saved->replicate()->forceFill(['product_code' => 'X', 'product_name' => 'Tritace'])->save();
        $this->expectException(\RuntimeException::class);
        $migration->down();
    }
}
