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
        $id = $this->browser->post('/api/v1/medicines', ['name' => ' Omeprazole ', 'strength' => '20  mg', 'unit' => 'capsules'])
            ->assertCreated()
            ->assertJsonPath('data.medicine.name', 'Omeprazole')
            ->assertJsonPath('data.medicine.strength', '20 mg')
            ->assertJsonPath('data.medicine.is_active', true)
            ->json('data.medicine.id');
        $this->browser->post('/api/v1/medicines', ['name' => 'Aspirin inhaler', 'strength' => '', 'unit' => 'inhalers'])
            ->assertCreated()
            ->assertJsonPath('data.medicine.strength', '');

        $this->browser->patch("/api/v1/medicines/{$id}", ['is_active' => false])->assertOk();
        $this->browser->get('/api/v1/medicines')
            ->assertJsonPath('data.medicines.*.name', ['Aspirin inhaler', 'Omeprazole'])
            ->assertJsonPath('data.medicines.1.is_active', false);
    }

    public function test_the_same_medicine_is_refused(): void
    {
        Medicine::factory()->create(['name' => 'Ramipril', 'strength' => '5 mg', 'unit' => 'tablets']);

        $this->browser->post('/api/v1/medicines', ['name' => 'ramipril', 'strength' => '5mg', 'unit' => 'tablets'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name', ['This medicine is already in the list.']);
        $this->browser->post('/api/v1/medicines', ['name' => 'Ramipril', 'strength' => '5 mg', 'unit' => 'capsules'])->assertCreated();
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

    /** INV-20 */
    public function test_the_unit_stays_once_the_medicine_is_used(): void
    {
        $unused = Medicine::factory()->create();
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'packs', 'pack_size' => 28])
            ->assertOk()->assertJsonPath('data.medicine.unit', 'packs')->assertJsonPath('data.medicine.pack_size', 28);

        $url = "/api/v1/inventory/{$unused->id}";
        $this->browser->post("{$url}/stock-in", [
            'quantity' => 5, 'batch_number' => 'A1', 'expires_on' => now()->addYear()->toDateString(), 'request_id' => (string) Str::uuid(),
        ])->assertOk();
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'tablets'])
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('unit');
        // The same unit, and other fields, may still be saved.
        $this->browser->patch("/api/v1/medicines/{$unused->id}", ['unit' => 'packs', 'strength' => '9 mg', 'pack_size' => null])
            ->assertOk()->assertJsonPath('data.medicine.strength', '9 mg')->assertJsonPath('data.medicine.pack_size', null)
            ->assertJsonPath('data.medicine.stock_quantity', 5);
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach ([['name' => null], ['name' => ['x']], ['name' => str_repeat('a', 151)], ['strength' => str_repeat('1', 51)], ['strength' => ['x']], ['unit' => 'boxes'], ['is_active' => 'x'], ['pack_size' => 0], ['pack_size' => 'x']] as $wrong) {
            $this->browser->post('/api/v1/medicines', ['name' => 'A', 'strength' => '1 mg', 'unit' => 'tablets', ...$wrong])
                ->assertUnprocessable()
                ->assertJsonValidationErrorFor(array_key_first($wrong));
        }

        $this->assertDatabaseCount('medicines', 0);
    }
}
