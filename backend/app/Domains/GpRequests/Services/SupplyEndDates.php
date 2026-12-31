<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\Patients\Models\Patient;

/**
 * When the patient's last supply of each medicine ends. The dates come from orders, and that
 * module does not exist yet, so none is known: every request is one group, without a "Too
 * early" warning. Read them here when it does. Grouping and warnings already use them.
 */
class SupplyEndDates
{
    /**
     * @param  list<string>  $medicineIds
     * @return array<string, string> Medicine ID => "YYYY-MM-DD". Unknown ones are left out.
     */
    public function of(Patient $patient, array $medicineIds): array
    {
        return [];
    }
}
