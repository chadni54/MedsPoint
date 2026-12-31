<?php

namespace App\Domains\Patients\Requests;

use App\Domains\Patients\Enums\ExportFormat;
use Illuminate\Validation\Rule;

/** The search and filters of the list, and a file format. */
class ExportPatientsRequest extends SearchPatientsRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), 'format' => ['required', Rule::enum(ExportFormat::class)]];
    }

    public function exportFormat(): ExportFormat
    {
        return $this->enum('format', ExportFormat::class);
    }
}
