<?php

namespace Tests\Feature\Medicines;

use App\Domains\Medicines\Models\Medicine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_changes_the_stock_unless_it_moved_in_the_meantime(): void
    {
        $medicine = Medicine::factory()->create();
        $url = "/api/v1/medicines/{$medicine->id}/stock";

        $this->browser->put($url, ['stock_quantity' => 420, 'seen_quantity' => 0])
            ->assertOk()
            ->assertJsonPath('data.medicine.stock_quantity', 420);
        $this->browser->put($url, ['stock_quantity' => 500, 'seen_quantity' => 0])
            ->assertConflict()
            ->assertJsonPath('code', 'STOCK_CHANGED')
            ->assertJsonPath('errors.stock_quantity', 420);

        foreach ([-1, 1.5, 'x', null, [1], 1_000_001] as $wrong) {
            $this->browser->put($url, ['stock_quantity' => $wrong, 'seen_quantity' => 420])->assertUnprocessable();
        }
        // Only that endpoint changes it.
        $this->browser->patch("/api/v1/medicines/{$medicine->id}", ['strength' => '9 mg', 'stock_quantity' => 7])->assertOk();
        $this->browser->put('/api/v1/medicines/019b7400-0000-7000-8000-000000000000/stock', ['stock_quantity' => 1, 'seen_quantity' => 0])->assertNotFound();
        $this->assertSame(420, $medicine->refresh()->stock_quantity);
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach ([['name' => null], ['name' => ['x']], ['name' => str_repeat('a', 151)], ['strength' => str_repeat('1', 51)], ['strength' => ['x']], ['unit' => 'boxes'], ['is_active' => 'x']] as $wrong) {
            $this->browser->post('/api/v1/medicines', ['name' => 'A', 'strength' => '1 mg', 'unit' => 'tablets', ...$wrong])
                ->assertUnprocessable()
                ->assertJsonValidationErrorFor(array_key_first($wrong));
        }

        $this->assertDatabaseCount('medicines', 0);
    }
}
