<?php

namespace App\Domains\Patients\Requests;

use App\Domains\Patients\Enums\ExportFormat;
use Illuminate\Foundation\Http\FormRequest;

class ImportPatientsRequest extends FormRequest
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
            'file' => ['bail', 'required', 'file', 'extensions:csv,xlsx', 'max:'.config('patients.import.max_kilobytes')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'Choose a file smaller than '.intdiv(config('patients.import.max_kilobytes'), 1024).' MB.',
            'file.*' => 'Choose a CSV or Excel (.xlsx) file.',
        ];
    }

    public function filePath(): string
    {
        return $this->file('file')->getRealPath();
    }

    public function fileFormat(): ExportFormat
    {
        return ExportFormat::from(strtolower($this->file('file')->getClientOriginalExtension()));
    }
}
