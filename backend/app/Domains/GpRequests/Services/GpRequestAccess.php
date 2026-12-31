<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Repositories\GpRequestRepository;
use App\Domains\GpRequests\Repositories\GpRequestSendRepository;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Services\PatientService;
use App\Shared\Exceptions\ApiException;

/** The checks that every change to a request starts with, and how it ends. */
class GpRequestAccess
{
    /** Longer than one try can take: the mail server gets 20 seconds. */
    public const ATTEMPT_SECONDS = 120;

    public function __construct(
        private readonly GpRequestRepository $requests,
        private readonly GpRequestSendRepository $sends,
        private readonly PatientService $patients,
    ) {}

    /**
     * Call inside a transaction. Refuses when the person saw an older version, or while an
     * email is being sent.
     */
    public function lockForChange(string $id, int $version): GpRequest
    {
        $request = $this->requests->lockOrFail($id);

        if ($request->version !== $version) {
            throw $this->versionConflict();
        }

        $this->sends->giveUpOld(
            $request,
            now()->subMinutes(config('gp_requests.email.give_up_minutes')),
            now()->subSeconds(self::ATTEMPT_SECONDS),
        );

        if ($this->sends->isQueued($request)) {
            throw new ApiException(
                'This request is being sent. Wait for the result.',
                409,
                errorCode: 'EMAIL_BEING_SENT',
            );
        }

        return $request;
    }

    public function save(GpRequest $request): void
    {
        if (! $this->requests->saveNextVersion($request)) {
            throw $this->versionConflict();
        }
    }

    /** The record to save on. Refuses an inactive patient (GP-12) and an eRD patient (GP-11). */
    public function patientForRequest(string $patientId): Patient
    {
        $patient = $this->patients->forNewWork($patientId);

        if ($patient->prescription_type === PrescriptionType::Erd) {
            throw new ApiException(
                'This is an eRD patient. No GP request is needed. The NHS releases each batch on schedule.',
                409,
                errorCode: 'PATIENT_ERD',
            );
        }

        return $patient;
    }

    public function wrongStatus(GpRequest $request): ApiException
    {
        return new ApiException(
            "This is not possible while the request is {$request->status->label()}.",
            409,
            errorCode: 'WRONG_STATUS',
        );
    }

    private function versionConflict(): ApiException
    {
        return new ApiException(
            'This request was changed by someone else. Reload the page to see the latest details.',
            409,
            errorCode: 'VERSION_CONFLICT',
        );
    }
}
