<?php

namespace App\Domains\Patients\Resources;

use App\Domains\Patients\Enums\ImportRowStatus;
use App\Domains\Patients\Support\PatientImportRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The counts, and the rows that somebody should look at. It never holds an NHS number.
 *
 * @property Collection<int, PatientImportRow> $resource
 */
class PatientImportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $count = fn (ImportRowStatus $status) => $this->resource
            ->filter(fn (PatientImportRow $row) => $row->is($status))
            ->count();

        return [
            'ready' => $count(ImportRowStatus::Ready),
            'existing' => $count(ImportRowStatus::Existing),
            'invalid' => $count(ImportRowStatus::Invalid),
            'rows' => $this->resource
                ->filter(fn (PatientImportRow $row) => $row->messages !== [])
                ->map(fn (PatientImportRow $row) => [
                    'row' => $row->number,
                    'full_name' => $row->input['full_name'],
                    'status' => $row->status->value,
                    'messages' => $row->messages,
                ])
                ->values(),
        ];
    }
}
