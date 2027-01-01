# Data and API

Code facts were checked on 1 January 2027.

## What exists for GP surgeries

`gp_surgeries`: `id` uuid, `name` 150, `email` 254 required, `is_active`, timestamps. `gps`: `id`, `gp_surgery_id`, `full_name` 120, `is_active`, timestamps. Patients, GP requests and orders point to them.

| Method | Path | Permission |
| --- | --- | --- |
| GET | `/gp-surgeries` | `patients.view` |
| POST | `/gp-surgeries` | `settings.manage` |
| PATCH | `/gp-surgeries/{surgery}` | `settings.manage` |
| POST | `/gp-surgeries/{surgery}/gps` | `settings.manage` |
| PATCH | `/gps/{gp}` | `settings.manage` |

Code: `GpSurgeryController`, `GpSurgeryService`, `GpSurgeryRepository`, `SaveGpSurgeryRequest`, `SaveGpRequest` (a GP, not a GP request), `GpSurgeriesPage.vue`, `GpSurgeryDialog.vue`. Keep them in Patients: three modules use the service.

Each change is recorded in `gp_surgery_events` (`GpSurgeryEvent`): surgery, GP if it is about one, event, old and new values, person, time.

Missing: a version, a limit for writes, and saving a surgery with its GP in one request.

## Changes for GP surgeries

- `version` unsigned integer, default 1, in `gp_surgeries`.
- `POST /gp-surgeries` also takes `gp_name`, and saves both in one transaction. `PATCH` takes `version`.
- Record each change of the message settings too, in a table like `gp_surgery_events`, or only with the recorder of `activity-logs-module` if that is built first.

## Table `patient_message_settings`

| Column | Type | Rule |
| --- | --- | --- |
| `message` | varchar(30) | PK: `delivery_booked`, `out_for_delivery`, `delivered`, `new_delivery_date`, `reminder_to_order` |
| `by_sms`, `by_email` | boolean | |
| `updated_by` | uuid | FK `users.id`, empty at first |
| `updated_at` | timestamp | |

- The migration inserts a row for each message that is built, with the values of screen 176. The module that adds a message adds its row.
- Check constraint, only on MySQL: no `by_sms` for `reminder_to_order`.
- One version for all rows, because they are saved together: a hash of the rows, or a row in a table of versions. Lock all rows by `message` before comparing.
- Write new migrations. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

## Endpoints for messages

Under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`, `can:settings.manage`.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/settings/patient-messages` | The rows with their texts, which channels are possible, whether SMS and email are set up, `version` |
| PUT | `/settings/patient-messages` | Save all rows. `throttle:setting-writes` (30 a minute, in `AppServiceProvider`), also for the surgeries |

```json
{
  "version": "…",
  "messages": { "reminder_to_order": { "email": true } },
  "confirm_nothing_sent": false
}
```

The keys must be exactly the messages that exist. If a message has no channel left and `confirm_nothing_sent` is not true, answer 409 `CONFIRM_NOTHING_SENT` with the names, as the reminder settings do with `CONFIRM_CURRENT_SUPPLIES`.

## Reminder to order

The box for email is a second switch for a message that has its own settings page.

- `ReminderSendService` reads the setting in the job, before it sends.
- Switched off, a planned message must not stay in the queue for ever, and must not all go out when it is switched on again. Mark it as stopped with a new reason.
- The Reminders page must say that the emails are switched off. It says so already when the mailer is not set up.
- Sending again by hand is refused too, with that reason.

Ask `reminders-module` for its rules first. Until this is built, leave the row out (SET-24).

## Sending (for the module that builds the messages)

`PatientMessageChannels::for(PatientMessage $message, Patient $patient): array` in `Settings/Services/`:

1. Read the row now, not from a cache
2. Leave out SMS without a provider or a mobile number, and email without a mailer or an address
3. Return SMS before email, or nothing

Then the job tries the first. It goes to the second only after a clear failure. After a timeout nobody knows whether the SMS went: `reminders-module` has the same case, so follow its rule.

An SMS provider is a new processor of patient data. It needs a contract, a place in the UK or EU, and its callbacks need a checked signature. Choose it with the client (open point C1). Do not add a package before that.

## Website

- Module `frontend/src/modules/settings/` with `SettingsPage.vue` and two tabs as routes: `settings/gp-surgeries` (exists) and `settings/messages`. `settings` goes to the first.
- Move "GP surgeries" out of the group Pharmacy, and add "Settings" to the group "Admin". Keep the old address and route name: links to it exist.
- The add and edit form becomes a page, as drawn. `GpSurgeryDialog.vue` stays for the other GPs.

## Code to reuse

| For | Use |
| --- | --- |
| nhs.net | `NhsMailAddress`, `NhsNetAddress` |
| One row of settings with its history | `ReminderSettingsRepository::save()`, `reminder_setting_changes` |
| A question from the server | `CONFIRM_CURRENT_SUPPLIES` in `ReminderSettingsService` |
| Is the mailer safe? | `ReminderMailer::isSetUp()`: it refuses the `log` mailer |
| Mobile numbers | `UkMobile` |
| Page parts | `ListTabs.vue`, `ErrorBox.vue`, `FieldError.vue`, `ConfirmDialog.vue`, `useFormSubmit`, `useUnsavedChanges`, `stores/flash.js` |
