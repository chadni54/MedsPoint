<?php

namespace App\Domains\GpRequests\Requests;

use App\Domains\GpRequests\Enums\RequestSource;
use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\GpRequests\Support\GpRequestFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchGpRequestsRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('gp_requests.search.max_length')],
            'gp_surgery_id' => ['bail', 'nullable', 'string', 'uuid'],
            'gp_id' => ['bail', 'nullable', 'string', 'uuid'],
            'source' => ['nullable', Rule::enum(RequestSource::class)],
            'days' => ['bail', 'nullable', 'integer', Rule::in(config('gp_requests.list.days_choices'))],
            'patient_id' => ['bail', 'nullable', 'string', 'uuid'],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): GpRequestFilters
    {
        // Left out means the usual period. An empty value means every date.
        $days = $this->has('days') ? $this->validated('days') : config('gp_requests.list.days');

        return new GpRequestFilters(
            status: $this->enum('status', RequestStatus::class),
            search: $this->validated('search'),
            gpSurgeryId: $this->validated('gp_surgery_id'),
            gpId: $this->validated('gp_id'),
            source: $this->enum('source', RequestSource::class),
            days: $days === null ? null : (int) $days,
            patientId: $this->validated('patient_id'),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
