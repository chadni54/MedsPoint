<?php

namespace App\Domains\Patients\Requests;

use App\Domains\Patients\Enums\PatientStatus;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Patients\Support\PatientFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchPatientsRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['bail', 'nullable', 'string', 'max:'.config('patients.search.max_length')],
            'prescription_type' => ['nullable', Rule::enum(PrescriptionType::class)],
            'gp_surgery_id' => ['bail', 'nullable', 'string', 'uuid'],
            'gp_id' => ['bail', 'nullable', 'string', 'uuid'],
            'status' => ['nullable', Rule::enum(PatientStatus::class)],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): PatientFilters
    {
        return new PatientFilters(
            search: $this->validated('search'),
            prescriptionType: $this->enum('prescription_type', PrescriptionType::class),
            gpSurgeryId: $this->validated('gp_surgery_id'),
            gpId: $this->validated('gp_id'),
            status: $this->enum('status', PatientStatus::class),
            searchesNhsNumber: NhsNumber::isVisibleTo($this),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
