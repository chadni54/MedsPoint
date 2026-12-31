<?php

namespace App\Domains\Patients\Requests;

/** Only the fields that are sent are changed. */
class UpdateAddressRequest extends StoreAddressRequest
{
    /** @return list<string> */
    protected function presence(): array
    {
        return ['sometimes', 'required'];
    }
}
