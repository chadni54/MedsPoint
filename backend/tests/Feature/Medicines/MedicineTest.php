<?php

namespace Tests\Feature\Medicines;

use App\Domains\Medicines\Models\Medicine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
