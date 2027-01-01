<?php

namespace App\Domains\Patients\Requests;

use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Rules\ValidNhsNumber;
use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Patients\Support\UkMobile;
use App\Domains\Patients\Support\UkPostcode;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The fields shared by Add patient, Edit patient and the address dialog. */
trait PatientFieldRules
{
    /**
     * Values are put into the stored format first, and checked after that.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalized(#[\SensitiveParameter] array $input): array
    {
        $input = array_intersect_key($input, array_flip([
            'nhs_number', 'full_name', 'mobile', 'email', 'rxweb_reference', 'delivery_note',
        ]));

        foreach ($input as $field => $value) {
            // Anything that is not text is left for the rules to refuse.
            if (is_string($value)) {
                $input[$field] = match ($field) {
                    'nhs_number' => NhsNumber::normalize($value),
                    'mobile' => UkMobile::normalize($value),
                    'email' => Str::lower($value),
                    default => Str::squish($value),
                };
            }
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $address
     * @return array<string, mixed>
     */
    protected function normalizedAddress(array $address): array
    {
        foreach ($address as $field => $value) {
            if (is_string($value)) {
                $address[$field] = $field === 'postcode' ? UkPostcode::normalize($value) : Str::squish($value);
            }
        }

        return $address;
    }

    /** @return array<string, list<mixed>> Without "required" or "sometimes". */
    protected function patientFields(): array
    {
        return [
            'nhs_number' => ['string', new ValidNhsNumber],
            'full_name' => ['string', 'max:120'],
            'mobile' => ['string', 'regex:'.UkMobile::PATTERN],
            'email' => ['nullable', 'string', 'email', 'max:254'],
            'gp_surgery_id' => ['string', 'uuid'],
            'gp_id' => ['nullable', 'string', 'uuid'],
            'prescription_type' => ['string', Rule::enum(PrescriptionType::class)],
            'next_gp_review' => ['nullable', 'string', 'date_format:Y-m-d', 'after:1999-12-31', 'before:2100-01-01'],
            'rxweb_reference' => ['nullable', 'string', 'max:30'],
            'delivery_note' => ['nullable', 'string', 'max:250'],
            'reminders_allowed' => ['boolean'],
        ];
    }

    /** @return array<string, list<mixed>> */
    protected function addressFields(): array
    {
        return [
            'address' => ['string', 'max:250'],
            'postcode' => ['string', 'regex:'.UkPostcode::PATTERN],
        ];
    }

    /** @return array<string, string> */
    protected function patientMessages(): array
    {
        return [
            'nhs_number.*' => ValidNhsNumber::MESSAGE,
            'full_name.required' => 'Enter the patient name.',
            'full_name.string' => 'Enter the patient name.',
            'full_name.max' => 'Use 120 characters or fewer.',
            'mobile.*' => 'Enter a full UK mobile number.',
            'email.*' => 'Enter a valid email address.',
            'gp_surgery_id.*' => 'Select the GP surgery.',
            'gp_id.*' => 'Select a GP of this surgery.',
            'prescription_type.*' => 'Select the prescription type.',
            'next_gp_review.*' => 'Enter a valid date.',
            'rxweb_reference.max' => 'Use 30 characters or fewer.',
            'delivery_note.max' => 'Use 250 characters or fewer.',
            'reminders_allowed.*' => 'Choose whether the patient gets reminders.',
        ];
    }

    /** @return array<string, string> */
    protected function addressMessages(string $prefix = ''): array
    {
        return [
            "{$prefix}address.required" => 'Enter the delivery address.',
            "{$prefix}address.string" => 'Enter the delivery address.',
            "{$prefix}address.max" => 'Use 250 characters or fewer.',
            "{$prefix}postcode.*" => 'Enter a valid UK postcode.',
        ];
    }
}
