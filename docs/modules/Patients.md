# Patients

Patients, their delivery addresses, change history, duplicates, export and import, and the GP surgeries used on the patient form. See [API.md](../API.md) for the session cookie, headers and error formats.

The page size and limits come from `backend/config/patients.php`.

## Rules for every endpoint here

- **NHS number:** people with `patients.view_nhs_number` receive all 10 digits. Everybody else receives `******0018`, in every response and in the change history.
- **Linked records:** the ID of a linked record opens its main record. A linked record cannot be changed: the answer is `409` with `code` `RECORD_LINKED`.
- **Formats:** mobile numbers are returned as `+447700900123`, postcodes as `M1 1AE`, dates as `YYYY-MM-DD` and times in UTC.
- **Limits:** 120 requests per minute for each person. Requests that change a patient are also limited to 30 per minute together, exports to 5 per minute and imports to 10 per minute.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

"Saved patient" below means:

```json
{ "id": "019b7400-0000-7000-8000-000000000001", "patient_code": "PT-1010", "status": "active", "version": 1 }
```

## Patients

### POST /api/v1/patients/search

Lists patients in patient ID order, 25 on a page. Linked records are left out. It is a `POST` so that a typed NHS number is not in the web address or the server's access log.

**Access:** staff session with `patients.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `search` | string | no | max 120. Part of the name, email or phone number, or of the NHS number for people who may see it. A match in a linked record finds its main record |
| `prescription_type` | string | no | `one_off`, `repeat` or `erd` |
| `gp_surgery_id` | string | no | uuid |
| `gp_id` | string | no | uuid |
| `status` | string | no | `active` or `inactive`. Both without it |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "patients": [
      {
        "id": "019b7400-0000-7000-8000-000000000001",
        "patient_code": "PT-1001",
        "full_name": "Test Patient",
        "nhs_number": "9990000018",
        "mobile": "+447700900123",
        "gp_surgery": { "id": "019b7400-0000-7000-8000-000000000002", "name": "Test Surgery" },
        "gp": { "id": "019b7400-0000-7000-8000-000000000003", "full_name": "Dr. Test Example" },
        "prescription_type": "repeat",
        "status": "active",
        "next_reminder_on": "2027-01-21",
        "has_address": true,
        "is_possible_duplicate": false
      }
    ],
    "meta": { "page": 1, "per_page": 25, "total": 1, "last_page": 1 }
  }
}
```

`gp` is `null` when only the surgery is known. `next_reminder_on` is the date of the next planned [reminder](Reminders.md), or `null`. `is_possible_duplicate` means that another record has the same mobile number, or the same name and postcode.

**Errors:** `401`, `403`, `422`.

### POST /api/v1/patients/export

Downloads the patients that match the search and filters. Each export is recorded with who, when, the filters and the number of patients. No copy stays on the server.

**Access:** staff session with `patients.export`. **Rate limit:** 5 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `format` | string | yes | `csv` or `xlsx` |

`search`, `prescription_type`, `gp_surgery_id`, `gp_id` and `status` work as in the search.

**Response `200`**: the file, not JSON. The columns are those of the import template, in the same order, then Patient ID and Status. The address is the primary one. NHS numbers are masked for people without `patients.view_nhs_number`.

**Errors:** `401`, `403`, `422` validation failed, or `code` `NOTHING_TO_EXPORT`: `No patients match these filters.`

### GET /api/v1/patients/import/template

Downloads an empty Excel file with the column headings for an import.

**Access:** staff session with `patients.import`. **Rate limit:** 10 per minute, together with the other import requests.

**Response `200`**: an `.xlsx` file, not JSON.

**Errors:** `401`, `403`.

### POST /api/v1/patients/import/check

Checks a file and saves nothing. Send it as `multipart/form-data`. The file is not kept.

**Access:** staff session with `patients.import`. **Rate limit:** 10 per minute, together with the other import requests.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `file` | file | yes | `.csv` or `.xlsx`, max 2 MB and 1,000 patients |

The first row with text has the headings. Columns can be in any order, and other columns are ignored. Only the first sheet of an Excel file is read.

| Column | Required | Rules |
| --- | --- | --- |
| NHS number, Patient name, Mobile number, Address, Postcode | yes | as for adding a patient |
| GP surgery | yes | the name of one active surgery. Import never creates a surgery or GP |
| GP name | no | the name of one active GP of that surgery |
| Prescription type | yes | One-off, Repeat or eRD |
| Next GP review | no | `DD/MM/YYYY`, `YYYY-MM-DD` or an Excel date |
| Email, RXWeb patient reference, Delivery note for the rider | no | as for adding a patient |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "import": {
      "ready": 48,
      "existing": 1,
      "invalid": 1,
      "rows": [
        { "row": 7, "full_name": "Test Patient", "status": "invalid", "messages": ["Enter a full UK mobile number."] },
        { "row": 12, "full_name": "Ann Example", "status": "existing", "messages": ["This NHS number belongs to PT-1001. Skipped."] },
        { "row": 15, "full_name": "Bob Example", "status": "ready", "messages": ["Possible duplicate of PT-1002."] }
      ]
    }
  }
}
```

`rows` has only the rows with a message. `row` is the row number in Excel. `full_name` is `null` when the cell is empty.

**Errors:** `401`, `403`, `422` validation failed, or `422` with one of these codes:

- `FILE_UNREADABLE`: the file is damaged or is not really CSV or Excel
- `COLUMNS_MISSING`: the message names the missing columns
- `FILE_EMPTY`: there are no patients under the headings
- `TOO_MANY_ROWS`

### POST /api/v1/patients/import

Checks the file again and adds every patient that is ready, each with a primary address. Patients who are already here are never changed. The patients are added together: after an unexpected error, none of them is saved. Each import is recorded with who, when, the format and the number of rows and patients added.

**Access:** staff session with `patients.import`. **Rate limit:** 10 per minute, together with the other import requests.

The file is the same as for the check.

**Response `201`**: `data.import`, as for the check. Here `ready` is the number of patients added. The message is, for example, `48 patients added`.

**Errors:** as for the check, and `422` `NOTHING_TO_IMPORT`: `This file has no new patients to add.`

### POST /api/v1/patients

Adds a patient with a primary address.

**Access:** staff session with `patients.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `nhs_number` | string | yes | 10 digits that pass the Modulus 11 check. Spaces are removed |
| `full_name` | string | yes | max 120 |
| `mobile` | string | yes | UK mobile number |
| `email` | string | no | valid email, max 254 |
| `address.address` | string | yes | max 250 |
| `address.postcode` | string | yes | UK postcode format |
| `gp_surgery_id` | string | yes | uuid of an active surgery |
| `gp_id` | string | no | uuid of an active GP of that surgery |
| `prescription_type` | string | yes | `one_off`, `repeat` or `erd` |
| `next_gp_review` | string | no | `YYYY-MM-DD`, from 2000 to 2099 |
| `rxweb_reference` | string | no | max 30 |
| `delivery_note` | string | no | max 250. No medicine details: the rider sees it |
| `reminders_allowed` | boolean | no | `false` when the patient asked for no medicine reminders. `true` without it |

**Response `201`**: `data.patient` is a saved patient.

**Errors:** `401`, `403`, `422`, and `409` when another patient has the NHS number:

```json
{
  "success": false,
  "message": "This NHS number belongs to PT-1001. Open that record.",
  "code": "NHS_NUMBER_USED",
  "errors": {
    "nhs_number": ["This NHS number belongs to PT-1001. Open that record."],
    "patient": { "id": "019b7400-0000-7000-8000-000000000001", "patient_code": "PT-1001" }
  }
}
```

### GET /api/v1/patients/{patient}

Returns one patient as one profile, with linked records and possible duplicates.

**Access:** staff session with `patients.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "patient": {
      "id": "019b7400-0000-7000-8000-000000000001",
      "patient_code": "PT-1001",
      "nhs_number": "9990000018",
      "full_name": "Test Patient",
      "mobile": "+447700900123",
      "email": "test@example.com",
      "gp_surgery": {
        "id": "019b7400-0000-7000-8000-000000000002",
        "name": "Test Surgery",
        "email": "test.surgery@nhs.net",
        "is_active": true
      },
      "gp": { "id": "019b7400-0000-7000-8000-000000000003", "full_name": "Dr. Test Example", "is_active": true },
      "prescription_type": "repeat",
      "next_gp_review": "2027-03-15",
      "rxweb_reference": "RX-50001",
      "delivery_note": "Ring the side door bell",
      "reminders_allowed": true,
      "status": "active",
      "version": 1,
      "created_by": "Example User",
      "created_at": "2026-12-31T09:00:00+00:00",
      "addresses": [
        {
          "id": "019b7400-0000-7000-8000-000000000004",
          "address": "1 Test Street, Manchester",
          "postcode": "M1 1AE",
          "label": null,
          "is_primary": true
        }
      ],
      "linked_records": [],
      "possible_duplicates": []
    }
  }
}
```

The primary address comes first. Each linked record and possible duplicate has `id`, `patient_code`, `full_name`, `nhs_number`, `mobile`, `status` and `addresses`.

**Errors:** `401`, `403`, `404`.

### PATCH /api/v1/patients/{patient}

Changes the fields that are sent. Each changed field becomes one row in the change history. If nothing is different, nothing is saved and the version stays the same.

**Access:** staff session with `patients.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version from the record that was edited |
| `address` | object | no | changes the primary address, or adds one. Needs `address` and `postcode` |

The other fields and rules are the same as for adding a patient. In addition:

- Without `patients.view_nhs_number`, sending `nhs_number` is refused with `422`.
- A new surgery clears the GP, unless `gp_id` is sent too.
- An inactive surgery or GP is accepted only if the patient already has it.

**Response `200`**: `data.patient` is a saved patient.

**Errors:** `401`, `403`, `404`, `422`, and `409` with one of these codes:

- `VERSION_CONFLICT`: `This patient was changed by someone else. Reload the page to see the latest details.`
- `NHS_NUMBER_USED`, as for adding a patient
- `RECORD_LINKED`

### POST /api/v1/patients/{patient}/deactivate

Marks a patient inactive. New orders, GP requests and deliveries are then refused, and open reminders are closed. Doing it twice changes nothing.

**Access:** staff session with `patients.change_status`. **Rate limit:** 30 per minute.

**Response `200`**: `data.patient` is a saved patient.

**Errors:** `401`, `403`, `404`, `409` `RECORD_LINKED`.

### POST /api/v1/patients/{patient}/activate

Makes a patient active again. Reminders that were stopped do not restart.

**Access:** staff session with `patients.change_status`. **Rate limit:** 30 per minute.

**Response `200`**: `data.patient` is a saved patient.

**Errors:** `401`, `403`, `404`, `409` `RECORD_LINKED`.

### GET /api/v1/patients/{patient}/changes

The change history of the patient and the records linked to it, newest first, 25 on a page.

**Access:** staff session with `patients.view`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "changes": [
      {
        "id": 1,
        "patient_code": "PT-1001",
        "field": "mobile",
        "old_value": "+447700900123",
        "new_value": "+447700900456",
        "changed_by": "Example User",
        "source": "edit_patient",
        "reference": null,
        "created_at": "2026-12-31T09:00:00+00:00"
      }
    ],
    "meta": { "page": 1, "per_page": 25, "total": 1, "last_page": 1 }
  }
}
```

- `field`: `nhs_number`, `full_name`, `mobile`, `email`, `gp_surgery`, `gp`, `prescription_type`, `next_gp_review`, `rxweb_reference`, `delivery_note`, `reminders_allowed` (`Yes` or `No`), `address`, `postcode`, `address_label`, `delivery_address` (an address added or removed), `primary_address`, `status`, `linked_record`, `linked_to`
- `source`: `edit_patient`, `add_address`, `edit_address`, `remove_address`, `change_status`, `link_records`, `undo_link`
- `changed_by` is `Patient` for a change made by the patient
- `reference` is the delivery that a change belongs to, if any

**Errors:** `401`, `403`, `404`, `422`.

## Delivery addresses

### POST /api/v1/patients/{patient}/addresses

Adds an address. The first address is always the primary one.

**Access:** staff session with `patients.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `address` | string | yes | max 250 |
| `postcode` | string | yes | UK postcode format |
| `label` | string | no | max 40, such as Work |
| `is_primary` | boolean | no | `true` replaces the old primary address |

**Response `201`**: `data.address` has `id`, `address`, `postcode`, `label` and `is_primary`.

**Errors:** `401`, `403`, `404`, `409` `RECORD_LINKED`, `422`.

### PATCH /api/v1/patients/{patient}/addresses/{address}

Changes the fields that are sent, or makes the address the primary one.

**Access:** staff session with `patients.edit`. **Rate limit:** 30 per minute.

The fields are the same as for adding an address, and none is required.

**Response `200`**: `data.address`, as for adding an address.

**Errors:** `401`, `403`, `404` also for an address of another patient, `422`, `409` `RECORD_LINKED`, or `409` `PRIMARY_ADDRESS_NEEDED` when `is_primary` is `false` for the primary address.

### DELETE /api/v1/patients/{patient}/addresses/{address}

Removes an address from the record. The row stays in the database. The only address may be removed.

**Access:** staff session with `patients.edit`. **Rate limit:** 30 per minute.

**Response `200`**: `data` is empty.

**Errors:** `401`, `403`, `404`, `409` `RECORD_LINKED`, or `409` `PRIMARY_ADDRESS_NEEDED`: `Choose another primary address first.`

## Duplicate records

### POST /api/v1/patients/{patient}/link

Links two records of the same person. Either one can be in the path. The older one becomes the main record. Nothing is deleted.

**Access:** staff session with `patients.link`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `other_patient_id` | string | yes | uuid, not the same record |

**Response `200`**: `data.patient` has the `id` and `patient_code` of the main record.

**Errors:** `401`, `403`, `404`, `422`, `409` `RECORD_LINKED` when one is already linked, `409` `RECORD_HAS_LINKS` when other records are linked to the newer one.

### DELETE /api/v1/patients/{patient}/link

Undoes a link. The path has the ID of the linked record, not of its main record.

**Access:** staff session with `patients.link`. **Rate limit:** 30 per minute.

**Response `200`**: `data.patient` has the `id` and `patient_code` of the record that is separate again.

**Errors:** `401`, `403`, `404`, `409` `RECORD_NOT_LINKED`.

### POST /api/v1/patients/{patient}/not-duplicate

Marks two records as different people, for example a family that shares a mobile number. The pair is not flagged again.

**Access:** staff session with `patients.link`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `other_patient_id` | string | yes | uuid, not the same record |

**Response `200`**: `data` is empty.

**Errors:** `401`, `403`, `404`, `422`.

## GP surgeries

### GET /api/v1/gp-surgeries

All surgeries with their GPs, in name order, inactive ones included.

**Access:** staff session with `patients.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "gp_surgeries": [
      {
        "id": "019b7400-0000-7000-8000-000000000002",
        "name": "Test Surgery",
        "email": "test.surgery@nhs.net",
        "is_active": true,
        "version": 1,
        "gps": [{ "id": "019b7400-0000-7000-8000-000000000003", "full_name": "Dr. Test Example", "is_active": true }]
      }
    ]
  }
}
```

**Errors:** `401`, `403`.

### POST /api/v1/gp-surgeries

Adds a surgery with its first GP. This and the next three endpoints record the person, the time, and the old and new values in `gp_surgery_events` and in the [activity logs](ActivityLogs.md).

**Access:** staff session with `settings.manage`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | yes | max 150. Refused when a surgery has the same name and email address |
| `email` | string | yes | an `@nhs.net` address, max 254. GP requests go there |
| `gp_name` | string | yes | max 120. The first GP |
| `is_active` | boolean | no | `true` without it |

**Response `201`**: `data.gp_surgery`, as in the list.

**Errors:** `401`, `403`, `422`.

### PATCH /api/v1/gp-surgeries/{surgery}

Changes the fields that are sent. An inactive surgery cannot be chosen for a patient. Patients who have it keep it.

**Access:** staff session with `settings.manage`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `name`, `email`, `is_active` | | no | as for a new surgery |

**Response `200`**: `data.gp_surgery`, as in the list.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT`, `422`.

### POST /api/v1/gp-surgeries/{surgery}/gps

Adds a GP to a surgery.

**Access:** staff session with `settings.manage`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `full_name` | string | yes | max 120 |
| `is_active` | boolean | no | `true` without it |

**Response `201`**: `data.gp` has `id`, `full_name` and `is_active`.

**Errors:** `401`, `403`, `404`, `422`.

### PATCH /api/v1/gps/{gp}

Changes the fields that are sent. An inactive GP cannot be chosen for a patient.

**Access:** staff session with `settings.manage`. **Rate limit:** 30 per minute.

The fields are the same as for adding a GP, and none is required.

**Response `200`**: `data.gp` has `id`, `full_name` and `is_active`.

**Errors:** `401`, `403`, `404`, `422`.
