<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\Patients\Enums\ExportFormat;
use App\Domains\Patients\Support\PatientFilters;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PatientExportRepository
{
    /** Who exported what, and when. The filters can hold a typed NHS number: never log them. */
    public function record(User $user, ExportFormat $format, PatientFilters $filters, int $rowCount): void
    {
        DB::table('patient_exports')->insert([
            'user_id' => $user->id,
            'format' => $format->value,
            'filters' => json_encode((object) $filters->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'row_count' => $rowCount,
            'created_at' => now(),
        ]);
    }
}
