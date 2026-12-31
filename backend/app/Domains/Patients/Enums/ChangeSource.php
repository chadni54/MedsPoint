<?php

namespace App\Domains\Patients\Enums;

/** Where a change was made. The Deliveries module will add the patient's secure link. */
enum ChangeSource: string
{
    case EditPatient = 'edit_patient';
    case AddAddress = 'add_address';
    case EditAddress = 'edit_address';
    case RemoveAddress = 'remove_address';
    case ChangeStatus = 'change_status';
    case LinkRecords = 'link_records';
    case UndoLink = 'undo_link';
}
