# Data and API

As written in SRS 04 sections 6 and 7, unless marked "Added here". Several points differ from the code: read [open-points.md](open-points.md) before creating migrations or endpoints.

## Contents

- Tables
- Database rules
- Endpoints
- Which statuses each action accepts
- Existing code to reuse
- Test data

## Tables

**`reminders`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `patient_id` | uuid | required, FK `patients.id` |
| `order_id` | uuid | FK `orders.id`, empty when added by hand without an order |
| `count_from` | varchar(20) | `medicine_start`, `delivery` |
| `channel` | varchar(10) | `email` only |
| `staff_call_days` | smallint | required, 1 or more. Days after the last message before staff call |
| `medicine_end_date` | date | the earliest end date in the group. Required, except for `waiting_delivery` and `closed` |
| `status` | varchar(20) | one of the seven codes |
| `close_reason` | varchar(20) | required when closed, empty otherwise |
| `reply_channel` | varchar(10) | `phone`, `email`, `in_person` |
| `reply_note` | varchar(500) | optional |
| `replied_at`, `reply_recorded_by` | timestamp, uuid | set when staff record the reply |
| `confirmed_at` | timestamp | Added here (B14): required when confirmed, also without a recorded reply |
| `version` | integer | goes up by 1 on each save (REM-46) |
| `created_by` | uuid | FK `users.id`, empty when the system created it from an order |
| `created_at`, `updated_at` | timestamp | required |

**`reminder_times`**, one row for each message in the list

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `reminder_id` | uuid | required, FK |
| `days_before` | smallint | required, 1 or more. Unique within a reminder |
| `send_time` | time | required, UK time |
| `send_date` | date | worked out. Empty until delivery when counting from delivery |
| `status` | varchar(10) | `planned`, `sent`, `failed`, `stopped`. `sent` and `failed` need a send date |
| `updated_at` | timestamp | required |

**`reminder_medicines`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `reminder_id` | uuid | required, FK |
| `medicine_id` | uuid | FK `medicines.id` |
| `medicine_name`, `strength` | varchar(150), varchar(50) | required. A copy. Unique together within a reminder. Save no strength as an empty text, as in `order_items` |
| `quantity`, `quantity_unit` | integer, varchar(20) | required, such as 30 tablets |
| `start_date` | date | empty until delivery when counting from delivery |
| `days_of_supply` | smallint | required, 1 or more |
| `end_date` | date | worked out from the two columns above (A3) |

**`reminder_messages`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | bigint | PK |
| `reminder_id` | uuid | required, FK |
| `reminder_time_id` | uuid | the planned row, in the same reminder. Unique, so that a planned message cannot go twice. Empty when staff send again |
| `channel` | varchar(10) | `email` only |
| `sent_to` | varchar(254) | the address at that time |
| `message_text` | text | the exact text sent |
| `result` | varchar(10) | `queued`, `sent`, `delivered`, `failed` |
| `failure_reason` | varchar(200) | a short reason, such as address not found |
| `provider_message_id` | varchar(100) | to match delivery reports |
| `sent_by` | uuid | FK `users.id`. Required when staff send again, empty for a planned message |
| `created_at`, `updated_at` | timestamp | required |

A retry uses the same row. With no email address there is no row here, only a failed `reminder_times` row and an event.

**`reminder_events`** (only added to): `id` bigint, `reminder_id` FK required, `event` varchar(40), `details` JSON with old and new values, `done_by` FK `users.id` (empty when the system did it), `created_at`.

Events: `created`, `date_changed`, `sent`, `failed`, `stopped`, `no_reply`, `reply_recorded`, `closed`. The SRS gives these as examples. Add `confirmed` for a confirmation by an order or GP request. Leave addresses and message text out of `details`.

**`reminder_settings`**, one row only

| Column | Type | Rule |
| --- | --- | --- |
| `count_from`, `channel` | as in `reminders` | start: `medicine_start`, `email` |
| `staff_call_days` | smallint | 1 or more. Empty until staff set it |
| `show_website`, `show_bewell`, `show_gp`, `show_staff` | boolean | at least one true. All start true |
| `updated_by`, `updated_at` | uuid, timestamp | who and when |

**`reminder_setting_times`**: `id` uuid, `days_before` smallint required, 1 or more, unique; `send_time` time, empty until staff set it. One row at the start, with 10 days and no time.

**`reminder_setting_changes`** (Added here, B15): `id` bigint, `details` JSON with old and new values, `changed_by` FK `users.id`, `created_at`. REM-16 needs a history, and the SRS has no table for it.

**Columns in other tables:** `gp_requests.reminder_id` uuid, FK, empty. `patients.reminders_allowed` boolean, default true, only if REM-26 is approved.

## Database rules

- When an end date changes, update `medicine_end_date` and every planned `send_date` in one transaction.
- When a reminder is confirmed or closed, its planned rows become `stopped` in the same transaction.
- The last row of `reminder_setting_times`, and of `reminder_times`, cannot be removed. The application checks this.
- All medicines in one reminder end within 7 days, counted from the first end date.
- REM-10 covers several rows, so no simple unique index can enforce it. Lock the patient row while checking and saving (Added here).
- Reminders, messages and history are never deleted by the application.
- **Indexes:** `reminder_times` on `status` with `send_date`; `reminders` on `status`, `patient_id`, `order_id`.
- Add check constraints for MySQL as `2026_12_31_120100_create_gp_requests_tables.php` does. The SRS tested these as refused: the same days before twice, a missing time, a second copy of a planned message, 0 days of supply, closed without a reason, a second settings row, an SMS channel.

**Send job.** It runs every 5 minutes, takes the planned rows that are due and locks each one. Lock the reminder before its rows, everywhere. Moving reminders to `no_reply` can run in the same job.

## Endpoints

All under `/api/v1`, for signed-in web users with the permission shown.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/reminders/search` | `reminders.view` | List with tab, search, filters, page and the count for each tab. Added here: whether the settings are complete, and the next reminder date (REM-33, 49) |
| POST | `/reminders/preview` | `reminders.edit` | Work out the dates and the message without saving |
| POST | `/reminders` | `reminders.edit` | Add a reminder. Saves one for each group |
| GET | `/reminders/{id}` | `reminders.view` | Details, medicines, messages and progress |
| PATCH | `/reminders/{id}` | `reminders.edit` | Change the messages that are not sent yet |
| POST | `/reminders/{id}/close` | `reminders.edit` | Remove, with the reason `removed` |
| POST | `/reminders/{id}/send-again` | `reminders.edit` | Send the message again |
| POST | `/reminders/{id}/reply` | `reminders.edit` | Record the patient's reply |
| GET, PUT | `/reminder-settings` | `reminders.settings` | Read or change the general settings |

Added here, because the screens need them: the starting values of Add reminder for one patient (medicines of the latest order, and the list from the settings), and the preview on the settings page, which has no patient. See B12.

The email supplier sends delivery reports to a separate address that checks that each report is genuine. Build it when the supplier is chosen (A5).

Send and check `version` on PATCH, close, send-again and reply. An old one gives 409 `VERSION_CONFLICT`.

**Preview**, with this project's snake_case names (the SRS uses camelCase):

```json
{
  "patient_id": "d2a4b0f6-3c55-4f0e-9a43-7e6c0c2f8a90",
  "count_from": "medicine_start",
  "times": [
    { "days_before": 10, "send_time": "09:00" },
    { "days_before": 5, "send_time": "09:00" }
  ],
  "medicines": [
    { "medicine_id": "...", "start_date": "2027-01-01", "days_of_supply": 30 }
  ]
}
```

`data` in the response. Medicines that end more than 6 days apart come back as separate reminders:

```json
{
  "reminders": [
    {
      "medicine_end_date": "2027-01-30",
      "medicines": ["Omeprazole 20 mg"],
      "times": [
        { "days_before": 10, "send_date": "2027-01-21", "send_time": "09:00", "date_passed": false },
        { "days_before": 5, "send_date": "2027-01-26", "send_time": "09:00", "date_passed": false }
      ]
    }
  ]
}
```

The SRS example identifies medicines by name and strength. Use `medicine_id`, as the other modules do.

## Which statuses each action accepts

Added here, worked out from the status rules.

| Action | Statuses |
| --- | --- |
| PATCH | `waiting_delivery`, `scheduled`: everything. `sent`, `failed`: only messages still `planned` |
| close | every status before `confirmed` |
| send-again | `sent`, `failed`, `no_reply`, and no `queued` message |
| reply | `sent`, `failed`, `no_reply` |
| Create GP request | `confirmed`, and no request points to the reminder |

## Existing code to reuse

Checked on 1 January 2027.

| Code | Use |
| --- | --- |
| `Orders\Support\SupplyDates::endsOn()` | the end date. For `medicine_start`, `order_items.ends_on` has it already |
| `GpRequests\Support\EndDateGroups::split()` | the 7 day groups. Its rows use the key `due_date` |
| `Patients\Services\PatientService::forNewWork()` | refuses an inactive patient and returns the main record |
| `PatientService::profileIds()` | the record and the ones linked to it, for the patient filter and the order check |
| `GpRequests\Services\GpRequestService::create()` | starts the request from a confirmed reminder, with source `reminder`. It does not know `reminder_id` yet |
| `GpRequests\Jobs\SendGpRequestEmail` and `GpRequestSendService` | the pattern for retries, one worker at a time, and errors without addresses |
| `GpRequests\Services\GpMailer` | the pattern for refusing an unsafe mailer. Do not send reminders through the `nhsmail` mailer, which is for patient details to GPs |
| `App\Shared\Support\UkDate` | today in the UK. It gives dates only, so add the time of day there |
| `OrderAccess::TRIES` | retries after a deadlock, for transactions that also lock orders |

`OrderLookup::lastEndDates()` leaves out failed orders, and does not say which order a date comes from. REM-18 needs a new query that excludes the reminder's own order.

## Test data

- Use the test NHS numbers in the `patients-module` skill, and `example.com` addresses with `Mail::fake()`. No development environment may email real patients.
- SQLite ignores row locks, so test "the job runs twice" on MySQL too, on a separate database. The local MySQL server is shared with other projects: never run `migrate:fresh` on it.
