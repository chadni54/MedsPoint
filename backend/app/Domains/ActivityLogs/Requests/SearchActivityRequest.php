<?php

namespace App\Domains\ActivityLogs\Requests;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Enums\ActivityModule;
use App\Domains\ActivityLogs\Support\ActivityFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchActivityRequest extends FormRequest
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
            'search' => ['bail', 'nullable', 'string', 'max:'.config('activity_logs.search.max_length')],
            'user_id' => ['bail', 'nullable', 'string', Rule::when($this->input('user_id') !== ActivityFilters::SYSTEM, ['uuid'])],
            'module' => ['nullable', Rule::enum(ActivityModule::class)],
            'action' => ['nullable', Rule::enum(ActivityAction::class)],
            'days' => ['bail', 'nullable', 'integer', Rule::in(config('activity_logs.list.days_choices'))],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): ActivityFilters
    {
        return new ActivityFilters(
            days: (int) ($this->validated('days') ?? config('activity_logs.list.days')),
            search: $this->validated('search'),
            userId: $this->validated('user_id'),
            module: $this->enum('module', ActivityModule::class),
            action: $this->enum('action', ActivityAction::class),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
