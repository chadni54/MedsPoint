<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Repositories\GpRequestRepository;
use App\Domains\Patients\Services\PatientService;
use Illuminate\Database\Eloquent\Collection;

/** For the Orders module: the requests that an order can be entered for. */
class ApprovedRequests
{
    public function __construct(
        private readonly GpRequestRepository $requests,
        private readonly PatientService $patients,
    ) {}

    /**
     * @param  ?string  $orderId  The order that is edited: its own request stays in the list.
     * @return Collection<int, GpRequest> Newest first, linked records included.
     */
    public function withoutOrder(string $patientId, ?string $orderId = null): Collection
    {
        return $this->requests->approvedWithoutOrder($this->patients->profileIds($patientId), $orderId);
    }

    /**
     * The approved request of this patient, or null.
     *
     * @param  bool  $lock  Inside a transaction: the decision cannot be corrected until it ends.
     */
    public function find(string $id, string $patientId, bool $lock = false): ?GpRequest
    {
        $request = $this->requests->approved($id, $lock);

        return $request !== null && in_array($request->patient_id, $this->patients->profileIds($patientId), true)
            ? $request
            : null;
    }
}
