# Reminders

A reminder emails a Repeat patient before the medicine runs out. One reminder covers the medicines that end within the same 7 days, and has one or more messages, for example 10 and 5 days before the end. Staff record the patient's reply. If the patient needs the medicine, the next step is a GP request. See [API.md](../API.md) for the session cookie, headers and error formats.

The limits used here come from `backend/config/reminders.php`.

## Rules for every endpoint here

- **Dates:** the start date is day 1. 30 days from 1 January end on 30 January, and "10 days before" is 21 January. The server works out every end date and send date. Dates are `YYYY-MM-DD`.
- **Times:** `send_time` is `HH:MM` in UK time, from `08:00` to `20:00`. All other times are in UTC.
- **Short supply:** a message that does not fit the days of supply is left out. If none is left, one goes at half of the supply. A 1-day supply gets no reminder.
- **Version:** every change sends the `version` that the person saw. An older one gives `409` with `code` `VERSION_CONFLICT`: load the reminder again.
- **Wrong status:** an action that does not fit the status gives `409` with `code` `WRONG_STATUS`. No endpoint accepts a status.
- **Reminders are never deleted.** Removing one closes it.
- **Limits:** 120 requests per minute for each person. Requests that save something are also limited to 30 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

| Status | Meaning | Actions |
| --- | --- | --- |
| `waiting_delivery` | Counts from a delivery. Not used until the Deliveries module is built | close |
| `scheduled` | No message has gone yet | change, close |
| `sent` | At least one message went, and there is no reply | reply, send again, change the messages that are left, close |
| `failed` | The latest message did not go. See `failure_reason` | the same as `sent` |
| `no_reply` | The staff call days after the last message have passed | reply, send again, close |
| `confirmed` | The patient needs the medicine, or has ordered it | create a GP request |
| `closed` | Finished without a next step. See `close_reason` | |

- `failure_reason`: `no_email`, `no_reminders` (the patient asked for none), `switched_off` (an Administrator switched reminder emails off in [Settings](Settings.md)) and `medicine_ended` mean that nothing was sent and staff must call. `address_refused`, `server_unavailable`, `not_set_up`, `timed_out` and `result_unknown` (the email may have arrived) are problems with sending.
- `close_reason`: `not_needed`, `medicine_changed`, `already_ordered`, `patient_inactive` or `removed`.

"Saved reminder" below means:

```json
{ "id": "019b7400-0000-7000-8000-000000000060", "status": "scheduled", "version": 2 }
```

Messages are sent by the command `medspoint:send-reminders`, which the scheduler runs every 5 minutes. No endpoint starts it.

## Reminders

### POST /api/v1/reminders/search

Lists reminders, 25 on a page, with the number of reminders in each tab. It is a `POST` so that a typed name or NHS number is not in the web address or the server's access log.

**Access:** staff session with `reminders.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `tab` | string | no | `today`, `upcoming`, `no_reply` or `confirmed`. Without it: all, with the closed ones |
| `search` | string | no | max 120. Part of the patient name or a medicine, or of the NHS number for people who may see it |
| `gp_surgery_id` | string | no | uuid |
| `gp_id` | string | no | uuid |
| `patient_id` | string | no | uuid. Includes the reminders of linked records |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "reminders": [
      {
        "id": "019b7400-0000-7000-8000-000000000060",
        "patient": {
          "id": "019b7400-0000-7000-8000-000000000001",
          "patient_code": "PT-1001",
          "full_name": "Test Patient",
          "mobile": "+447700900123"
        },
        "medicines": ["Amlodipine 5 mg", "Folic acid 5 mg"],
        "medicine_start_date": "2027-01-01",
        "medicine_end_date": "2027-01-30",
        "days_left": 9,
        "next_reminder": { "send_date": "2027-01-26", "send_time": "09:00" },
        "last_sent_at": "2027-01-21T09:00:04+00:00",
        "status": "sent",
        "failure_reason": null,
        "close_reason": null,
        "is_being_sent": false,
        "confirmed_at": null,
        "reply_channel": null,
        "gp_request": null,
        "next_order": null,
        "version": 3
      }
    ],
    "counts": { "today": 18, "upcoming": 42, "no_reply": 6, "confirmed": 9 },
    "next_date": "2027-01-22",
    "is_setup_complete": true,
    "is_email_set_up": true,
    "is_email_switched_on": true,
    "meta": { "page": 1, "per_page": 25, "total": 18, "last_page": 1 }
  }
}
```

- One reminder can be in two tabs, and the counts ignore `search`.
- `days_left` counts from today to the end date, and is below zero when the medicine has ended.
- `gp_request` and `next_order` are `{ "id", "request_code" }` and `{ "id", "order_code" }` when the next supply is under way.
- `next_date` is the date of the next planned message after today.
- `is_setup_complete` is `false` until the settings are filled in. No reminder is created before that.
- `is_email_set_up` is `false` when no mail account is set up. Messages then wait.
- `is_email_switched_on` is `false` when reminder emails are switched off in Settings. Reminders that are due then go to the tab No reply.

**Errors:** `401`, `403`, `404` unknown patient, `422`.

### GET /api/v1/reminders/{reminder}

Returns one reminder.

**Access:** staff session with `reminders.view`. **Rate limit:** 120 per minute.

**Response `200`**: the fields of the list, with these added or changed:

```json
{
  "success": true,
  "message": "",
  "data": {
    "reminder": {
      "id": "019b7400-0000-7000-8000-000000000060",
      "patient": {
        "id": "019b7400-0000-7000-8000-000000000001",
        "patient_code": "PT-1001",
        "full_name": "Test Patient",
        "mobile": "+447700900123",
        "email": "test@example.com",
        "reminders_allowed": true,
        "prescription_type": "repeat",
        "status": "active",
        "gp": "Dr. Test Example"
      },
      "order": { "id": "019b7400-0000-7000-8000-000000000040", "order_code": "ORD-1256" },
      "count_from": "medicine_start",
      "staff_call_days": 2,
      "medicines": [
        {
          "medicine_id": "019b7400-0000-7000-8000-000000000010",
          "label": "Amlodipine 5 mg",
          "quantity": 30,
          "quantity_label": "30 tablets",
          "start_date": "2027-01-01",
          "days_of_supply": 30,
          "end_date": "2027-01-30"
        }
      ],
      "times": [
        { "days_before": 10, "send_date": "2027-01-21", "send_time": "09:00", "status": "sent" },
        { "days_before": 5, "send_date": "2027-01-26", "send_time": "09:00", "status": "planned" }
      ],
      "messages": [
        {
          "id": "019b7400-0000-7000-8000-000000000070",
          "sent_to": "test@example.com",
          "text": "Hello Test, ...",
          "result": "sent",
          "failure_reason": null,
          "finished_at": "2027-01-21T09:00:04+00:00",
          "created_at": "2027-01-21T09:00:02+00:00",
          "sent_by": null
        }
      ],
      "reply_note": null,
      "replied_at": null,
      "reply_recorded_by": null,
      "created_by": "Test Staff",
      "created_at": "2027-01-01T09:00:00+00:00",
      "updated_at": "2027-01-21T09:00:04+00:00"
    }
  }
}
```

- `times.*.status`: `planned`, `sent`, `failed` or `stopped`.
- `messages.*.result`: `queued`, `sent`, `failed` or `stopped`. `sent` means that the mail server accepted the email, not that it arrived. `text` is exactly what was sent. `sent_by` is `null` for a message that went by itself.
- `gp` is the name of the surgery when the GP is not known.

**Errors:** `401`, `403`, `404`.

### GET /api/v1/reminders/form/{patient}

Returns the starting values of a new reminder: the newest supply of each medicine, and the general settings.

**Access:** staff session with `reminders.edit`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "is_setup_complete": true,
    "patient": {
      "id": "019b7400-0000-7000-8000-000000000001",
      "patient_code": "PT-1001",
      "full_name": "Test Patient",
      "email": "test@example.com",
      "reminders_allowed": true
    },
    "count_from": "medicine_start",
    "times": [{ "days_before": 10, "send_time": "09:00" }],
    "staff_call_days": 2,
    "medicines": [
      {
        "medicine_id": "019b7400-0000-7000-8000-000000000010",
        "label": "Amlodipine 5 mg",
        "start_date": "2027-01-01",
        "days_of_supply": 30,
        "end_date": "2027-01-30"
      }
    ]
  }
}
```

**Errors:** `401`, `403`, `404`, and `409` with `PATIENT_INACTIVE` or `PATIENT_NOT_REPEAT`.

### POST /api/v1/reminders/preview

Works out the dates and the first message. It saves nothing.

**Access:** staff session with `reminders.edit`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `medicines` | array | yes | 1 to 50 |
| `medicines.*.medicine_id` | string | no | uuid. Only used to name the medicine in an error |
| `medicines.*.start_date` | string | yes | `YYYY-MM-DD`, from 2000 to 2099 |
| `medicines.*.days_of_supply` | integer | yes | 1 to 366 |
| `times` | array | no | 1 to 10. The general settings without it |
| `times.*.days_before` | integer | yes | 1 to 365, each only once |
| `times.*.send_time` | string | no | `HH:MM`, `08:00` to `20:00` |
| `patient_id` | string | no | uuid. Needed for `message` |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "is_setup_complete": true,
    "end_dates": ["2027-01-30"],
    "reminders": [
      {
        "medicine_end_date": "2027-01-30",
        "medicines": [0],
        "times": [
          { "days_before": 10, "send_time": "09:00", "send_date": "2027-01-21", "date_passed": false, "sends_on": "2027-01-21" }
        ],
        "is_too_late": false
      }
    ],
    "unused_times": [],
    "message": { "to": "test@example.com", "subject": "Your medicine from Medspoint Pharmacy", "text": "Hello Test, ..." }
  }
}
```

- `reminders` has one entry for each group of medicines that end within the same 7 days. `medicines` are positions in the list that was sent.
- `date_passed`: the send date has passed. `sends_on` is the day on which the message really goes, or `null` when it does not go.
- `is_too_late`: no message can go before the medicine ends.
- `unused_times` are positions in `times` that fit no group.
- `message` is `null` without `patient_id`, and `to` is `null` when the patient has no email address.

**Errors:** `401`, `403`, `404` unknown patient, `409` with `PATIENT_INACTIVE`, `422`.

### POST /api/v1/reminders

Adds a reminder by hand. Medicines that end in different weeks each get their own reminder.

**Access:** staff session with `reminders.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `patient_id` | string | yes | uuid of an active Repeat patient. A linked record is saved on its main record |
| `count_from` | string | yes | `medicine_start`. `delivery` is refused until Medspoint records deliveries |
| `staff_call_days` | integer | yes | 1 to 60. Staff call this many days after the last message |
| `times` | array | yes | 1 to 10 |
| `times.*.days_before` | integer | yes | 1 to 365, each only once, and smaller than the longest supply |
| `times.*.send_time` | string | yes | `HH:MM`, `08:00` to `20:00` |
| `medicines` | array | yes | 1 to 50, each only once |
| `medicines.*.medicine_id` | string | yes | uuid of a medicine from an order of this patient |
| `medicines.*.start_date` | string | yes | `YYYY-MM-DD`. Changes the reminder only, not the order |
| `medicines.*.days_of_supply` | integer | yes | 1 to 366 |

**Response `201`**: `data.reminders` is a list of saved reminders, each with `next_reminder` as in the list.

**Errors:** `401`, `403`, `404`, `422` with every problem at once, and `409` with one of these codes:

- `REMINDER_SETTINGS_INCOMPLETE`: fill in the general settings first.
- `SAME_REMINDER_EXISTS`: an open reminder has the same patient, medicine and end date.
- `MEDICINE_ENDED`: no message can go before a medicine ends.
- `PATIENT_INACTIVE` or `PATIENT_NOT_REPEAT`.

### PATCH /api/v1/reminders/{reminder}

Changes the messages that have not gone. `times` replaces all of them. Messages that were sent stay as they are.

**Access:** staff session with `reminders.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |
| `staff_call_days` | integer | yes | 1 to 60 |
| `times` | array | yes | as for a new reminder. May be empty once a message was sent |
| `medicines` | array | no | as for a new reminder, only while `scheduled`, and only medicines of this reminder that end within the same 7 days |

**Response `200`**: `data.reminder` is a saved reminder.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `VERSION_CONFLICT`, `WRONG_STATUS`, `ALREADY_SENT` (medicines sent after a message went), `EMAIL_BEING_SENT` or `SAME_REMINDER_EXISTS`.

### POST /api/v1/reminders/{reminder}/close

Removes a reminder: it is closed with the reason `removed`, and its planned messages stop.

**Access:** staff session with `reminders.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |

**Response `200`**: `data.reminder` is a saved reminder.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `VERSION_CONFLICT` or `WRONG_STATUS`.

### POST /api/v1/reminders/{reminder}/send-again

Sends the message again. The staff call days start again when it was sent.

**Access:** staff session with `reminders.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |

**Response `202`**: `data.reminder` is a saved reminder. The email is waiting. Load the reminder again until `is_being_sent` is `false`.

**Errors:** `401`, `403`, `404`, `422`, and `409` with one of these codes:

- `VERSION_CONFLICT`, `WRONG_STATUS` or `EMAIL_BEING_SENT`
- `PATIENT_INACTIVE`, `PATIENT_NO_REMINDERS` or `PATIENT_NO_EMAIL`
- `ALREADY_ORDERED`: an order or GP request for the medicine exists.
- `MEDICINE_ENDED`: call the patient instead.
- `REMINDER_EMAILS_OFF`: reminder emails are switched off in Settings.
- `REMINDER_EMAIL_NOT_SET_UP`: no mail account is set up.

### POST /api/v1/reminders/{reminder}/reply

Records what the patient said. Planned messages stop.

**Access:** staff session with `reminders.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |
| `answer` | string | yes | `needs_medicine` (becomes `confirmed`), `not_needed` or `medicine_changed` (both become `closed`) |
| `reply_channel` | string | yes | `phone`, `email` or `in_person` |
| `note` | string | no | max 500, no NHS number |

**Response `200`**: `data.reminder` is a saved reminder.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `VERSION_CONFLICT` or `WRONG_STATUS`, also before any message went.

To create the GP request, send the reminder's ID as `reminder_id` to [POST /api/v1/gp-requests](GpRequests.md).

## Settings

### GET /api/v1/reminder-settings

Returns the general settings.

**Access:** staff session with `reminders.settings`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "settings": {
      "count_from": "medicine_start",
      "times": [{ "days_before": 10, "send_time": "09:00" }, { "days_before": 5, "send_time": "09:00" }],
      "staff_call_days": 2,
      "show_website": true,
      "show_bewell": true,
      "show_gp": true,
      "show_staff": true,
      "is_complete": true,
      "can_count_from_delivery": false,
      "earliest_time": "08:00",
      "latest_time": "20:00",
      "updated_by": "Test Staff",
      "updated_at": "2027-01-01T09:00:00+00:00",
      "example_message": {
        "subject": "Your medicine from Medspoint Pharmacy",
        "first": "Hello Alex, ...",
        "later": "Hello Alex, We wrote to you on ..."
      }
    }
  }
}
```

`send_time` and `staff_call_days` are `null` until somebody fills them in. `example_message` uses a made-up name.

**Errors:** `401`, `403`.

### PUT /api/v1/reminder-settings

Saves all settings. They apply to new reminders. Only the ways to order also apply to messages of existing reminders. Every change is kept with the old and new value, the person and the time.

**Access:** staff session with `reminders.settings`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `count_from` | string | yes | `medicine_start` |
| `times` | array | yes | 1 to 10, as for a new reminder |
| `staff_call_days` | integer | yes | 1 to 60 |
| `show_website`, `show_bewell`, `show_gp`, `show_staff` | boolean | yes | the ways to order in the message. At least one is `true` |
| `confirm_current_supplies` | boolean | no | see below |

**Response `200`**: `data.settings` as above.

**Errors:** `401`, `403`, `422`, and `409` with `CONFIRM_CURRENT_SUPPLIES`. When the settings become complete for the first time, patients who have medicine now get a reminder too. The error says how many. Send the same input with `confirm_current_supplies` `true` to continue.

```json
{
  "success": false,
  "message": "These settings also create reminders for the medicines that patients have now. Check the numbers and confirm.",
  "code": "CONFIRM_CURRENT_SUPPLIES",
  "errors": { "patients": 42, "patients_emailed_next": 7 }
}
```
