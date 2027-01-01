<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\StockBatch;
use App\Domains\Medicines\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Medicine> */
class MedicineFactory extends Factory
{
    protected $model = Medicine::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_code' => 'TEST-'.fake()->unique()->numerify('######'),
            'name' => ucfirst(fake()->unique()->lexify('testmed??????')),
            'strength' => '20 mg',
            'unit' => 'tablets',
            'is_active' => true,
        ];
    }

    /** One batch, without a movement: enough to dispense from. */
    public function withStock(int $quantity, string $batchNumber = 'TEST1', ?string $expiresOn = null): static
    {
        return $this->afterCreating(fn (Medicine $medicine) => $quantity === 0 ? null : (new StockBatch)->forceFill([
            'medicine_id' => $medicine->id, 'batch_number' => $batchNumber, 'expires_on' => $expiresOn, 'quantity' => $quantity,
        ])->save());
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
