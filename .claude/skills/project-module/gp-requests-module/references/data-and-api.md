# Data and API

As written in SRS 03 sections 5 and 6, unless marked "Added here". Several points differ from the current code: read [open-points.md](open-points.md) before creating migrations or endpoints.

## Tables

**`gp_requests`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `request_code` | varchar(20) | unique, created by the system, such as GPR-0312 |
| `patient_id` | uuid | required, FK `patients.id` |
| `source` | varchar(20) | `website`, `bewell_app`, `pharmacy_staff`, `reminder` |
| `status` | varchar(20) | one of the six codes, default `pending` |
| `due_date` | date | earliest medicine end date in the request, empty when none is known |
| `send_from` | date | when the reorder window opens. Set together with `due_date`, and not after it |
| `sync_requested` | boolean | true when the message asks for a one-off short supply, default false |
| `gp_surgery_id` | uuid | required, FK `gp_surgeries.id` |
| `gp_id` | uuid | optional, FK `gps.id` |
| `gp_email` | varchar(254) | required for NHSmail. A copy, so later changes to the surgery do not alter it |
| `message_to_gp` | varchar(500) | optional |
| `send_method` | varchar(20) | `nhsmail`, `gp_portal`; required once sent |
| `sent_on` | date | required once sent |
| `reply_date` | date | required with a decision, not before `sent_on` |
| `reply_channel` | varchar(20) | `nhsmail`, `gp_portal`, `rxweb`, `phone` |
| `decision_note` | varchar(500) | optional |
| `decided_by` | uuid | required with a decision, FK `users.id` |
| `patient_told_at`, `patient_told_by` | timestamptz, uuid | set by Mark patient told |
| `reminder_id` | uuid | optional, FK `reminders.id` |
| `previous_request_id` | uuid | optional, FK `gp_requests.id`, for GP-44 |
| `version` | integer | goes up by 1 on each save (GP-46) |
| `requested_at` | timestamptz | when the patient ordered |
| `created_by` | uuid | FK `users.id`, empty if a website or app order arrives by itself |
| `created_at`, `updated_at` | timestamptz | required |

**`gp_request_items`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `gp_request_id` | uuid | required, FK |
| `medicine_id` | uuid | FK to the medicines list (Medicines SRS) |
| `medicine_name`, `strength` | varchar(150), varchar(50) | required. A copy, so the request shows what was asked. Unique together within a request |
| `quantity`, `quantity_unit` | integer, varchar(20) | required, 1 or more, such as 28 tablets |
| `due_date` | date | when this medicine ends, empty when not known |
| `decision` | varchar(10) | `waiting`, `approved`, `rejected`; default `waiting` |
| `rejection_reason` | varchar(200) | required when rejected, empty otherwise |

**`gp_request_sends`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | bigint | PK |
| `gp_request_id` | uuid | required, FK |
| `method` | varchar(20) | `nhsmail`, `gp_portal` |
| `to_email` | varchar(254) | required for NHSmail |
| `message_text` | text | the exact email text (GP-32). Contains the full NHS number |
| `result` | varchar(10) | `queued`, `sent`, `failed`. Only one `queued` row per request |
| `failure_reason` | varchar(200) | such as address not found |
| `portal_reference`, `note` | varchar(60), varchar(500) | optional, from Mark as sent |
| `sent_by` | uuid | required, FK `users.id` |
| `created_at` | timestamptz | required |

**`gp_request_events`** (only added to): `id` bigint, `gp_request_id` FK required, `event` varchar(40), `details` JSON with old and new values, `done_by` FK `users.id` (empty when the system did it), `created_at`.

Events: `created`, `edited`, `sent`, `email_failed`, `decision_saved`, `decision_corrected`, `patient_told`. The SRS gives these as examples, so more can be added.

**`medicine_sync_flags`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `patient_id` | uuid | required, FK. Only one open flag per patient |
| `status` | varchar(10) | `open`, `requested`, `dismissed`; default `open` |
| `gp_request_id` | uuid | FK. Required when `requested`, empty otherwise |
| `resolved_by`, `resolved_at` | uuid, timestamptz | required when the flag is no longer open |
| `created_at` | timestamptz | required |

`gp_surgeries` and `gps` belong to the `patients-module` skill. Do not create them here.

## Database rules

- A decision is saved for all medicines, the request status and the history in one transaction.
- When an order is split into several requests, all of them are saved in one transaction.
- Requests, sends and history are never deleted by the application.
- The order points to the request it came from. That column belongs to the Orders module.
- The SRS tested these as database constraints on PostgreSQL 16. All were refused: a repeated medicine, a rejection without a reason, a send without a date, incomplete decisions, a `send_from` after `due_date`, a flag closed without a request.

**Indexes**: `gp_requests` on `status` with `sent_on`, `status` with `send_from`, `patient_id`, `gp_surgery_id`, `requested_at`.

## Endpoints

All under `/api/v1`, for signed-in web users with the permission shown.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/gp-requests/search` | `gp_requests.view` | List with tab, search, filters, page and the count for each tab |
| POST | `/gp-requests/preview` | `gp_requests.edit` | Group the medicines by end date, without saving |
| POST | `/gp-requests` | `gp_requests.edit` | Create one Pending request for each group |
| GET | `/gp-requests/{id}` | `gp_requests.view` | Details, warnings and progress |
| PATCH | `/gp-requests/{id}` | `gp_requests.edit` | Edit before sending, and ask for a one-off short supply |
| POST | `/gp-requests/{id}/send` | `gp_requests.edit` | Send, or send again, by NHSmail |
| POST | `/gp-requests/{id}/mark-sent` | `gp_requests.edit` | Record a send on the GP portal |
| GET | `/gp-requests/{id}/sends` | `gp_requests.view` | Every send, with the email text |
| PUT | `/gp-requests/{id}/decision` | `gp_requests.decide` | Save or correct the decision for all medicines |
| POST | `/gp-requests/{id}/patient-told` | `gp_requests.decide` | Mark patient told |
| POST | `/gp-requests/{id}/copy` | `gp_requests.edit` | New request from the rejected medicines |
| GET | `/patients/{id}/sync-flag` | `gp_requests.view` | The patient's open flag |
| POST | `/sync-flags/{id}/dismiss` | `gp_requests.edit` | Dismiss the flag |

**Which statuses each action accepts** (Added here, worked out from the status rules):

| Action | Statuses |
| --- | --- |
| PATCH | `pending`, all fields. `email_failed`, GP email and sending method only |
| send, mark-sent | `pending`, `email_failed`, and no `queued` send |
| decision | `sent`. The three decided statuses while no order is entered |
| patient-told, copy | `rejected`, `partly_approved` |

**Record a decision**, request as written in the SRS (see open point A3 for the naming style):

```json
{
  "version": 3,
  "replyDate": "2026-12-23",
  "replyChannel": "nhsmail",
  "note": null,
  "items": [
    { "id": "5b0c6a52-4d0e-4c55-9a7e-0d2f6b1c7e01", "decision": "approved" },
    { "id": "c1f7d9b4-7a33-4b8e-8f21-3e5a9d0b6c02", "decision": "rejected", "reason": "Medication review needed" }
  ]
}
```

Response 200: `requestCode`, `status`, `version`.

- One medicine without a decision: 422, nothing saved. The item IDs must match the request's items exactly, with none missing, repeated or from another request.
- An old `version`: 409 `version_conflict`.

## Test data

- Use the test NHS numbers in the `patients-module` skill. The wireframe samples fail the check.
- The wireframe addresses, such as `gp@example.com`, fail the nhs.net rule. An invented nhs.net address could belong to a real person, so tests must use `Mail::fake()`, and no development environment may have a working nhs.net account.
