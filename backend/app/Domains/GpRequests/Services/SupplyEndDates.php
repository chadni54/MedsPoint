<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Services\PatientService;

/** When the patient's last supply of each medicine ends. The dates come from the orders. */
class SupplyEndDates
{
    public function __construct(
        private readonly OrderLookup $orders,
        private readonly PatientService $patients,
    ) {}

    /**
     * @param  list<string>  $medicineIds
     * @return array<string, string> Medicine ID => "YYYY-MM-DD". Unknown ones are left out.
     */
    public function of(Patient $patient, array $medicineIds): array
    {
        return $this->orders->lastEndDates($this->patients->profileIds($patient->id), $medicineIds);
    }
}
