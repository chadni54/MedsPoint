<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Repositories\GpRequestRepository;
use Carbon\CarbonInterface;

/** What the Reminders module needs to know about GP requests. It uses no other module. */
class RequestLookup
{
    public function __construct(private readonly GpRequestRepository $requests) {}

    /**
     * Medicines that a request already asks for: one that waits, or an approved one that still
     * needs its order.
     *
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineKeys
     * @param  CarbonInterface  $since  Older approved requests do not count. Staff can have entered
     *                                  their order in another way.
     * @return array<string, string> Medicine key => request ID.
     */
    public function openWith(array $patientIds, array $medicineKeys, ?string $exceptId, CarbonInterface $since): array
    {
        return $this->requests->openWith($patientIds, $medicineKeys, $exceptId, $since);
    }
}
