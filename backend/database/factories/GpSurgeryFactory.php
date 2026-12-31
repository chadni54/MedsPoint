<?php

namespace Database\Factories;

use App\Domains\Patients\Models\Gp;
use App\Domains\Patients\Models\GpSurgery;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GpSurgery> */
class GpSurgeryFactory extends Factory
{
    protected $model = GpSurgery::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Surgery',
            'email' => 'test.surgery@nhs.net',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function withGp(string $name = 'Dr. Test Example'): static
    {
        return $this->afterCreating(function (GpSurgery $surgery) use ($name): void {
            (new Gp)->forceFill(['gp_surgery_id' => $surgery->id, 'full_name' => $name])->save();
        });
    }
}
