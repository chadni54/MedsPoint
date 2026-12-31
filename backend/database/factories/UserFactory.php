<?php

namespace Database\Factories;

use App\Domains\Authentication\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * An active pharmacy staff user whose password is "correct-horse", unless told otherwise.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_type' => 'pharmacy_staff',
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('correct-horse'),
            'status' => UserStatus::Active,
        ];
    }

    public function administrator(): static
    {
        return $this->state(['user_type' => 'administrator']);
    }

    public function pharmacyStaff(): static
    {
        return $this->state(['user_type' => 'pharmacy_staff']);
    }

    public function dispatcher(): static
    {
        return $this->state(['user_type' => 'dispatcher']);
    }

    public function rider(): static
    {
        return $this->state(['user_type' => 'delivery_rider']);
    }

    public function invited(): static
    {
        return $this->state(['status' => UserStatus::Invited]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => UserStatus::Inactive]);
    }
}
