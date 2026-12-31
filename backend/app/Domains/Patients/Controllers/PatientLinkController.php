<?php

namespace App\Domains\Patients\Controllers;

use App\Domains\Patients\Requests\OtherPatientRequest;
use App\Domains\Patients\Services\PatientLinkService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientLinkController
{
    public function __construct(private readonly PatientLinkService $links) {}

    public function store(OtherPatientRequest $request, string $patient): JsonResponse
    {
        $main = $this->links->link($patient, $request->validated('other_patient_id'), $request->user());

        return ApiResponse::success(
            ['patient' => ['id' => $main->id, 'patient_code' => $main->patient_code]],
            "Records linked. {$main->patient_code} is the main record",
        );
    }

    public function destroy(Request $request, string $patient): JsonResponse
    {
        $record = $this->links->undo($patient, $request->user());

        return ApiResponse::success(
            ['patient' => ['id' => $record->id, 'patient_code' => $record->patient_code]],
            "Link undone. {$record->patient_code} is a separate record again",
        );
    }

    public function notDuplicate(OtherPatientRequest $request, string $patient): JsonResponse
    {
        $this->links->markNotDuplicate($patient, $request->validated('other_patient_id'), $request->user());

        return ApiResponse::success(message: 'Marked as not a duplicate');
    }
}
