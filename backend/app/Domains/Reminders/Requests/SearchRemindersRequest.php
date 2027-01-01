<?php

namespace App\Domains\Reminders\Requests;

use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Reminders\Enums\ReminderTab;
use App\Domains\Reminders\Support\ReminderFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRemindersRequest extends FormRequest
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
            'tab' => ['nullable', Rule::enum(ReminderTab::class)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('reminders.search.max_length')],
            'gp_surgery_id' => ['bail', 'nullable', 'string', 'uuid'],
            'gp_id' => ['bail', 'nullable', 'string', 'uuid'],
            'patient_id' => ['bail', 'nullable', 'string', 'uuid'],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): ReminderFilters
    {
        return new ReminderFilters(
            tab: $this->enum('tab', ReminderTab::class),
            search: $this->validated('search'),
            gpSurgeryId: $this->validated('gp_surgery_id'),
            gpId: $this->validated('gp_id'),
            patientId: $this->validated('patient_id'),
            searchesNhsNumber: NhsNumber::isVisibleTo($this),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
