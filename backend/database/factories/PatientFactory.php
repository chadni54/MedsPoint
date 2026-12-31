<?php

namespace Database\Factories;

use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientAddress;
use App\Domains\Patients\Support\NhsNumber;
use App\Models\User;
use App\Shared\Support\NumberSequence;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * An active patient without an address. The NHS number is from the 999 test range, which
 * is never issued.
 *
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = DB::transaction(fn () => NumberSequence::next('patients'));

        return [
            'code_number' => $number,
            'patient_code' => "PT-{$number}",
            'nhs_number' => self::testNhsNumber($number),
            'full_name' => fake()->unique()->name(),
            // 07700 900000 to 900999 are reserved for drama and tests.
            'mobile' => '+447700900'.str_pad((string) ($number % 1000), 3, '0', STR_PAD_LEFT),
            'email' => null,
            'gp_surgery_id' => GpSurgery::factory(),
            'prescription_type' => 'repeat',
            'created_by' => User::factory(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => 'inactive']);
    }

    public function withAddress(string $address = '1 Test Street, Manchester', string $postcode = 'M1 1AE'): static
    {
        return $this->afterCreating(function (Patient $patient) use ($address, $postcode): void {
            (new PatientAddress)->forceFill([
                'patient_id' => $patient->id,
                'address' => $address,
                'postcode' => $postcode,
                'is_primary' => true,
                'created_by' => $patient->created_by,
            ])->save();
        });
    }

    /** The nth valid number of the 999 range. */
    public static function testNhsNumber(int $n): string
    {
        $base = 999_000_000 + $n * 10;

        do {
            for ($digit = 0; $digit <= 9; $digit++) {
                if (NhsNumber::isValid($base.$digit)) {
                    return $base.$digit;
                }
            }
            $base++;
        } while (true);
    }
}
