# Data and API

As written in SRS 02 sections 4 and 5. Several points differ from the current code: read [open-points.md](open-points.md) before creating migrations or endpoints.

## Tables

**`patients`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `patient_code` | varchar(20) | unique, created by the system, such as PT-1001 |
| `nhs_number` | char(10) | required, digits only, unique index |
| `full_name` | varchar(120) | required |
| `mobile` | varchar(20) | required |
| `email` | varchar(254) | optional |
| `gp_surgery_id` | uuid | required, FK `gp_surgeries.id` |
| `gp_id` | uuid | optional, FK `gps.id` |
| `prescription_type` | varchar(10) | `one_off`, `repeat`, `erd` |
| `next_gp_review` | date | optional |
| `rxweb_reference` | varchar(30) | optional |
| `delivery_note` | varchar(250) | optional |
| `status` | varchar(10) | `active`, `inactive`; default `active` |
| `linked_to_patient_id` | uuid | FK `patients.id`, set when this record is a linked duplicate |
| `version` | integer | goes up by 1 on each save (PAT-29) |
| `created_by`, `updated_by` | uuid | FK `users.id` |
| `created_at`, `updated_at` | timestamptz | required |

**`patient_addresses`**: `id` uuid, `patient_id` FK required, `address` varchar(250) required, `postcode` varchar(8) required, `label` varchar(40) optional, `is_primary` boolean, `is_active` boolean (false when removed), `created_by` FK `users.id`, `created_at`.

**`gp_surgeries`**: `id` uuid, `name` varchar(150) required, `email` varchar(254) required (NHSmail address for GP requests), `is_active` default true.

**`gps`**: `id` uuid, `gp_surgery_id` FK, `full_name` varchar(120) required, `is_active` default true.

**`patient_changes`** (only added to, never changed)

| Column | Type | Rule |
| --- | --- | --- |
| `id` | bigint | PK |
| `patient_id` | uuid | FK `patients.id` |
| `field` | varchar(60) | what changed |
| `old_value`, `new_value` | text | empty when there was no value |
| `changed_by_type` | varchar(10) | `user`, `patient` |
| `changed_by` | uuid | FK `users.id`, empty when the patient made the change |
| `source` | varchar(30) | such as `edit_patient`, `add_address`, `secure_link` |
| `reference` | varchar(30) | optional, the delivery a change belongs to, such as DR-3101 |
| `created_at` | timestamptz | required |

**`patient_exports`**: `id` bigint, `user_id` FK, `format` (`csv`, `xlsx`), `filters` JSON, `row_count` integer, `created_at`.

**`patient_imports`**: `id` bigint, `user_id` FK, `format` (`csv`, `xlsx`), `row_count` integer, `added_count` integer, `created_at`.

**`patient_duplicate_dismissals`** (pairs marked "Not a duplicate"): `patient_id` FK, the lower of the two ids; `other_patient_id` FK; PK on both; `dismissed_by` FK `users.id`; `created_at`. Eloquent does not support a composite primary key, so insert with `insertOrIgnore`.

## Database rules

- At most one active primary address per patient, enforced by a unique index.
- A patient cannot be linked to itself or to a record that is already linked. A main record cannot be linked to another until its own links are undone. Lock both rows while checking.
- A patient change and its history rows are saved in one transaction.
- Rows in `patients` and `patient_changes` are never deleted by the application.
- Mobile numbers are stored as `+447700900123`, postcodes in capitals with one space.
- Names are compared without letter case or extra spaces.

**Indexes**: `patients` on `full_name`, `mobile`, `email`, `status`, `gp_surgery_id`; `patient_addresses` on `postcode`; `patient_changes` on `patient_id` with `created_at`.

## Endpoints

All under `/api/v1`, for signed-in web users with the permission shown.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/patients/search` | `patients.view` | List, with search, filters and page. POST keeps the search text out of the URL |
| POST | `/patients` | `patients.edit` | Add a patient |
| GET | `/patients/{id}` | `patients.view` | View a patient |
| PATCH | `/patients/{id}` | `patients.edit` | Edit a patient |
| POST | `/patients/{id}/deactivate` | `patients.change_status` | Mark inactive |
| POST | `/patients/{id}/activate` | `patients.change_status` | Make active again |
| POST | `/patients/{id}/addresses` | `patients.edit` | Add an address |
| PATCH, DELETE | `/patients/{id}/addresses/{addressId}` | `patients.edit` | Edit, set as primary, or remove an address |
| POST, DELETE | `/patients/{id}/link` | `patients.link` | Link a duplicate, or undo it |
| POST | `/patients/{id}/not-duplicate` | `patients.link` | Mark a pair as not a duplicate |
| GET | `/patients/{id}/changes` | `patients.view` | Change history |
| POST | `/patients/export` | `patients.export` | Create a CSV or Excel file |
| GET | `/patients/import/template` | `patients.import` | Empty Excel file with the headings |
| POST | `/patients/import/check` | `patients.import` | Check a file without saving |
| POST | `/patients/import` | `patients.import` | Add the patients of a file |
| GET | `/gp-surgeries` | `patients.view` | Surgeries with their GPs, for the form |
| POST | `/gp-surgeries` | `settings.manage` | Add a surgery |
| PATCH | `/gp-surgeries/{id}` | `settings.manage` | Edit a surgery or make it inactive |
| POST | `/gp-surgeries/{id}/gps` | `settings.manage` | Add a GP |
| PATCH | `/gps/{id}` | `settings.manage` | Edit a GP or make them inactive |

The other tabs use the endpoints of their own modules, filtered by patient.

An address must belong to the patient in the path. Otherwise answer 404.

**Add a patient**, request as written in the SRS (see open point A3 for the naming style):

```json
{
  "nhsNumber": "9990000018",
  "fullName": "Test Patient",
  "mobile": "07700 900123",
  "email": null,
  "address": { "address": "1 Test Street, Manchester", "postcode": "M1 1AE" },
  "gpSurgeryId": "0b7e1c9e-5a0f-4a53-8a7f-0d5b1f7f2c11",
  "gpId": null,
  "prescriptionType": "repeat",
  "nextGpReview": "2027-03-15",
  "rxwebReference": "RX-50001",
  "deliveryNote": "Ring the side door bell"
}
```

Response 201: `id`, `patientCode`, `status`, `version`.

**Conflicts, 409**
- `nhs_number_used`, with the ID of the other patient
- `version_conflict`, when the saved version is newer than the one the edit started from

## Test data

Never use a real NHS number. The wireframe samples, such as 000 000 0001, fail the check. These are from the 999 range, which is never issued, and pass it:

`9990000018`, `9990000026`, `9990000034`, `9990000042`, `9990000050`, `9990000069`, `9990000077`, `9990000085`, `9990000093`, `9990000107`, `9990000115`, `9990000123`
