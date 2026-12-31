<?php

namespace App\Domains\GpRequests\Enums;

enum RequestEventType: string
{
    case Created = 'created';
    case Edited = 'edited';
    case Sent = 'sent';
    case EmailFailed = 'email_failed';
    case DecisionSaved = 'decision_saved';
    case DecisionCorrected = 'decision_corrected';
    case PatientTold = 'patient_told';
}
