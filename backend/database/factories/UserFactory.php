<?php

namespace Database\Factories;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Riders\Enums\RiderType;
use App\Domains\Riders\Models\RiderProfile;
use App\Models\User;
use App\Shared\Support\NumberSequence;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * An active pharmacy staff user whose password is "correct-horse", unless told otherwise.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    protected static ?string $pin;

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

    /** With the PIN 482913, which the rider chose. */
    public function rider(): static
    {
        return $this->state(['user_type' => 'delivery_rider', 'phone' => '+447700900321'])->afterCreating(function (User $rider): void {
            DB::transaction(function () use ($rider): void {
                $number = NumberSequence::next('riders');
                (new RiderProfile)->forceFill([
                    'user_id' => $rider->id,
                    'rider_number' => $number,
                    'rider_code' => "RD-{$number}",
                    'rider_type' => RiderType::InHouse,
                    'pin_hash' => static::$pin ??= Hash::make('482913'),
                    'must_change_pin' => false,
                ])->save();
            });
        });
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
