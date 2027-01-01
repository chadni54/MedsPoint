<?php

namespace App\Domains\Patients\Controllers;

use App\Domains\Patients\Enums\ExportFormat;
use App\Domains\Patients\Enums\ImportRowStatus;
use App\Domains\Patients\Requests\ImportPatientsRequest;
use App\Domains\Patients\Resources\PatientImportResource;
use App\Domains\Patients\Services\PatientImportService;
use App\Domains\Patients\Support\PatientImportRow;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientImportController
{
    public function __construct(private readonly PatientImportService $imports) {}

    public function template(): StreamedResponse
    {
        $file = $this->imports->template();

        return response()->streamDownload(
            function () use ($file): void {
                fpassthru($file);
                fclose($file);
            },
            'patients-template.xlsx',
            ['Content-Type' => ExportFormat::Xlsx->contentType()],
        );
    }

    public function check(ImportPatientsRequest $request): JsonResponse
    {
        return ApiResponse::success(['import' => new PatientImportResource($this->imports->check($request->filePath()))]);
    }

    public function store(ImportPatientsRequest $request): JsonResponse
    {
        $rows = $this->imports->import($request->filePath(), $request->fileFormat(), $request->user());
        $added = $rows->filter(fn (PatientImportRow $row) => $row->is(ImportRowStatus::Ready))->count();

        return ApiResponse::success(
            ['import' => new PatientImportResource($rows)],
            $added.' '.Str::plural('patient', $added).' added',
            201,
        );
    }
}
