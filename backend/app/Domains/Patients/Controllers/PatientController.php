<?php

namespace App\Domains\Patients\Controllers;

use App\Domains\Patients\Enums\PatientStatus;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Requests\ExportPatientsRequest;
use App\Domains\Patients\Requests\ListChangesRequest;
use App\Domains\Patients\Requests\SearchPatientsRequest;
use App\Domains\Patients\Requests\StorePatientRequest;
use App\Domains\Patients\Requests\UpdatePatientRequest;
use App\Domains\Patients\Resources\PatientChangeResource;
use App\Domains\Patients\Resources\PatientListResource;
use App\Domains\Patients\Resources\PatientResource;
use App\Domains\Patients\Services\PatientExportService;
use App\Domains\Patients\Services\PatientService;
use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Reminders\Services\ReminderLookup;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientController
{
    public function __construct(
        private readonly PatientService $patients,
        private readonly ReminderLookup $reminders,
    ) {}

    public function search(SearchPatientsRequest $request): JsonResponse
    {
        $page = $this->patients->search($request->filters(), $request->page());
        $duplicates = $this->patients->possibleDuplicates($page->getCollection());
        $nextDates = $request->user()->can('reminders.view') ? $this->reminders->nextDates($page->getCollection()) : [];

        return ApiResponse::success([
            'patients' => $page->getCollection()->map(
                fn (Patient $patient) => new PatientListResource($patient, $duplicates->has($patient->id), $nextDates[$patient->id] ?? null),
            ),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function store(StorePatientRequest $request): JsonResponse
    {
        $patient = $this->patients->add($request->validated(), $request->user());

        return ApiResponse::success(['patient' => $this->saved($patient)], "Patient {$patient->patient_code} added", 201);
    }

    public function show(string $patient): JsonResponse
    {
        return ApiResponse::success(['patient' => new PatientResource($this->patients->profile($patient))]);
    }

    public function update(UpdatePatientRequest $request, string $patient): JsonResponse
    {
        $saved = $this->patients->edit(
            $patient,
            (int) $request->validated('version'),
            Arr::except($request->validated(), 'version'),
            $request->user(),
        );

        return ApiResponse::success(['patient' => $this->saved($saved)], "Changes saved for {$saved->full_name}");
    }

    public function deactivate(Request $request, string $patient): JsonResponse
    {
        $saved = $this->patients->changeStatus($patient, PatientStatus::Inactive, $request->user());

        return ApiResponse::success(['patient' => $this->saved($saved)], "{$saved->full_name} marked inactive");
    }

    public function activate(Request $request, string $patient): JsonResponse
    {
        $saved = $this->patients->changeStatus($patient, PatientStatus::Active, $request->user());

        return ApiResponse::success(['patient' => $this->saved($saved)], "{$saved->full_name} is active again");
    }

    public function changes(ListChangesRequest $request, string $patient): JsonResponse
    {
        $page = $this->patients->changes($patient, $request->page());

        return ApiResponse::success([
            'changes' => PatientChangeResource::collection($page->getCollection()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function export(ExportPatientsRequest $request, PatientExportService $exports): StreamedResponse
    {
        $format = $request->exportFormat();
        $file = $exports->export($request->filters(), $format, NhsNumber::isVisibleTo($request), $request->user());

        return response()->streamDownload(
            function () use ($file): void {
                fpassthru($file);
                fclose($file);
            },
            'patients-'.now('Europe/London')->format('Y-m-d').".{$format->value}",
            ['Content-Type' => $format->contentType(), 'Cache-Control' => 'no-store, private'],
        );
    }

    /** @return array{id: string, patient_code: string, status: string, version: int} */
    private function saved(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'patient_code' => $patient->patient_code,
            'status' => $patient->status->value,
            'version' => $patient->version,
        ];
    }
}
