<?php

namespace App\Domains\Patients\Support;

/** The columns of the import template. An export has them too, so that it can be imported. */
class PatientFileColumns
{
    /** Heading => field. A star marks a required one. The labels are those of the Add patient form. */
    public const ALL = [
        'NHS number *' => 'nhs_number',
        'Patient name *' => 'full_name',
        'Mobile number *' => 'mobile',
        'Email' => 'email',
        'Address *' => 'address',
        'Postcode *' => 'postcode',
        'GP surgery *' => 'gp_surgery',
        'GP name' => 'gp',
        'Prescription type *' => 'prescription_type',
        'RXWeb patient reference' => 'rxweb_reference',
        'Next GP review' => 'next_gp_review',
        'Delivery note for the rider' => 'delivery_note',
    ];
}
