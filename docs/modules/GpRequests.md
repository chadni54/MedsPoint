# GP requests

A GP request asks a patient's GP to approve a repeat prescription. Staff check it, send it by NHSmail or on the GP online portal, and record the GP's answer for each medicine. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/gp_requests.php`.

## Rules for every endpoint here

- **NHS number:** people with `patients.view_nhs_number` receive all 10 digits. Everybody else receives `******0018`, also inside the text of an email. The GP always receives the full number.
- **Version:** every change sends the `version` that the person saw, except `copy`. An older one gives `409` with `code` `VERSION_CONFLICT`: load the request again.
- **While an email is being sent**, every change gives `409` with `code` `EMAIL_BEING_SENT`.
- **Wrong status:** an action that does not fit the status gives `409` with `code` `WRONG_STATUS`.
- **Dates** are `YYYY-MM-DD`, and "today" is the date in the UK. Times are in UTC.
- **NHS numbers in notes** and in the message to the GP are refused with `422`, also with spaces, dots or dashes between the digits.
- **Limits:** 120 requests per minute for each person. Requests that change something are also limited to 30 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

| Status | Meaning | Actions |
| --- | --- | --- |
| `pending` | Not sent yet | edit, send, mark as sent |
| `email_failed` | The email did not reach the GP | edit the GP email and method, send, mark as sent |
| `sent` | Waiting for the GP | decision |
| `approved` | Every medicine approved | correct the decision, until an order is entered |
| `partly_approved` | Some approved, some rejected | correct the decision, until an order is entered; patient told; copy |
| `rejected` | Every medicine rejected | correct the decision, patient told, copy |

"Saved request" below means:

```json
{ "id": "019b7400-0000-7000-8000-000000000020", "request_code": "GPR-0312", "status": "pending", "version": 2 }
```

## Requests

### POST /api/v1/gp-requests/search

Lists requests, 25 on a page, with the number of requests in each tab. The newest are first, but with `status` `sent` the longest wait is first. It is a `POST` so that a typed patient name is not in the web address or the server's access log.

**Access:** staff session with `gp_requests.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `status` | string | no | one of the six statuses. All without it |
| `search` | string | no | max 120. Part of the patient name or ID, the request ID or a medicine |
| `gp_surgery_id` | string | no | uuid |
| `gp_id` | string | no | uuid |
| `source` | string | no | `website`, `bewell_app`, `pharmacy_staff` or `reminder` |
| `days` | integer | no | `7`, `30`, `90` or `365`. `30` when it is left out, every date when it is `null`. It hides only decided requests |
| `patient_id` | string | no | uuid. Includes the requests of linked records |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "gp_requests": [
      {
        "id": "019b7400-0000-7000-8000-000000000020",
        "request_code": "GPR-0312",
        "patient": { "id": "019b7400-0000-7000-8000-000000000001", "full_name": "Test Patient" },
        "source": "website",
        "first_medicine": "Omeprazole 20 mg",
        "item_count": 2,
        "gp_surgery": { "id": "019b7400-0000-7000-8000-000000000002", "name": "Test Surgery" },
        "gp": { "id": "019b7400-0000-7000-8000-000000000003", "full_name": "Dr. Test Example" },
        "requested_at": "2026-12-22T10:00:00+00:00",
        "status": "sent",
        "is_being_sent": false,
        "is_review_due": false,
        "is_too_early": false,
        "send_method": "nhsmail",
        "sent_on": "2026-12-22",
        "days_waiting": 4,
        "version": 3,
        "is_patient_told": false,
        "order": null
      }
    ],
    "counts": { "all": 30, "pending": 7, "sent": 3, "email_failed": 1, "approved": 14, "partly_approved": 3, "rejected": 2 },
    "meta": { "page": 1, "per_page": 25, "total": 3, "last_page": 1 }
  }
}
```

- `counts` follow the filters, but not `status` or `search`.
- `days_waiting` is `null` unless the status is `sent`.
- `order` is the order entered for this request: `{ "id": "...", "order_code": "ORD-1256" }`, or `null`.
- Requests with a rejected medicine also have `rejections`: the rejected medicines, in the form of `items` below.

**Errors:** `401`, `403`, `404` unknown patient, `422`.

### POST /api/v1/gp-requests

Creates a Pending request. If the medicines end in different weeks, each group gets its own request. The end dates come from the patient's orders. A medicine without an order has none and joins the first group.

**Access:** staff session with `gp_requests.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `patient_id` | string | yes | uuid. A linked record is saved on its main record |
| `source` | string | to send | `website`, `bewell_app`, `pharmacy_staff` or `reminder` |
| `gp_surgery_id` | string | yes | uuid of an active surgery |
| `gp_id` | string | no | uuid of an active GP of that surgery |
| `gp_email` | string | to send by NHSmail | an nhs.net address, max 254. The surgery's address without it. It never changes the surgery |
| `send_method` | string | to send | `nhsmail` or `gp_portal` |
| `message_to_gp` | string | no | max 500 |
| `items` | array | yes | 1 to 50 medicines, each only once |
| `items.*.medicine_id` | string | yes | uuid of an active medicine |
| `items.*.quantity` | integer | yes | 1 to 10000 |
| `for_sending` | boolean | no | `true` also requires the fields marked "to send". Use it before `/send` |
| `allow_repeats` | boolean | no | `true` saves although another open request asks for the same medicine |
| `reminder_id` | string | no | uuid of a confirmed [reminder](Reminders.md) of this patient. It sets `source` to `reminder` |

Saving a request ends the open reminders for the same medicines: the patient has ordered.

**Response `201`**: `data.gp_requests` is a list of saved requests.

**Errors:** `401`, `403`, `404` unknown patient, `422`, and `409` with one of these codes:

- `PATIENT_INACTIVE`: make the patient active first.
- `PATIENT_ERD`: an eRD patient needs no GP request.
- `REMINDER_NOT_CONFIRMED`: record the patient's reply on the reminder first.
- `REMINDER_HAS_GP_REQUEST`: a request was already created from this reminder.
- `MEDICINE_ALREADY_REQUESTED`: only a warning. Send the same input with `allow_repeats` to continue.

```json
{
  "success": false,
  "message": "GPR-0309 already asks for this medicine. Open it, or continue.",
  "code": "MEDICINE_ALREADY_REQUESTED",
  "errors": { "open_requests": [{ "id": "019b7400-0000-7000-8000-000000000021", "request_code": "GPR-0309" }] }
}
```

### GET /api/v1/gp-requests/{gpRequest}

Returns one request.

**Access:** staff session with `gp_requests.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "gp_request": {
      "id": "019b7400-0000-7000-8000-000000000020",
      "request_code": "GPR-0312",
      "status": "partly_approved",
      "version": 4,
      "is_being_sent": false,
      "patient": {
        "id": "019b7400-0000-7000-8000-000000000001",
        "patient_code": "PT-1001",
        "full_name": "Test Patient",
        "nhs_number": "9990000018",
        "mobile": "+447700900123"
      },
      "source": "website",
      "requested_at": "2026-12-22T10:00:00+00:00",
      "created_by": "Test Staff",
      "gp_surgery": { "id": "019b7400-0000-7000-8000-000000000002", "name": "Test Surgery", "is_active": true },
      "gp": { "id": "019b7400-0000-7000-8000-000000000003", "full_name": "Dr. Test Example" },
      "gp_email": "test.surgery@nhs.net",
      "message_to_gp": null,
      "items": [
        {
          "id": "019b7400-0000-7000-8000-000000000030",
          "medicine_id": "019b7400-0000-7000-8000-000000000010",
          "medicine_name": "Folic acid",
          "strength": "5 mg",
          "label": "Folic acid 5 mg",
          "quantity": 28,
          "quantity_unit": "tablets",
          "quantity_label": "28 tablets",
          "due_date": null,
          "decision": "rejected",
          "rejection_reason": "Medication review needed"
        }
      ],
      "due_date": null,
      "send_from": null,
      "review_was_due_on": null,
      "is_too_early": false,
      "send_method": "nhsmail",
      "sent_on": "2026-12-22",
      "days_waiting": null,
      "last_send": {
        "id": 12,
        "method": "nhsmail",
        "to_email": "test.surgery@nhs.net",
        "result": "sent",
        "failure_reason": null,
        "sent_on": null,
        "portal_reference": null,
        "note": null,
        "sent_by": "Test Staff",
        "created_at": "2026-12-22T10:05:00+00:00",
        "finished_at": "2026-12-22T10:05:02+00:00"
      },
      "reply_date": "2026-12-23",
      "reply_channel": "nhsmail",
      "decision_note": null,
      "decided_by": "Test Staff",
      "patient_told_at": null,
      "patient_told_by": null,
      "previous_request": null,
      "reminder_id": null,
      "copies": [],
      "order": null
    }
  }
}
```

- `review_was_due_on` is the review date of the patient when it has passed and the request can still be sent.
- `send_from` is the first reminder date of these medicines. Without a reminder, it comes from the general reminder settings.
- `reminder_id` is the reminder that the request was created from.
- `is_too_early` means that today is before `send_from`. Neither warning stops a send.
- `copies` are new requests for the rejected medicines.
- `order` is as in the list.

**Errors:** `401`, `403`, `404`.

### PATCH /api/v1/gp-requests/{gpRequest}

Changes the fields that are sent. `items` replaces the whole list. A Pending request accepts every field of `POST /api/v1/gp-requests` except `patient_id`. After a failed email only `gp_email` and `send_method` can be changed.

**Access:** staff session with `gp_requests.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |

**Response `200`**: `data.gp_request` is a saved request. The version stays the same when nothing changed.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `VERSION_CONFLICT`, `EMAIL_BEING_SENT`, `WRONG_STATUS`, `ALREADY_EMAILED` or `MEDICINE_ALREADY_REQUESTED`.

### POST /api/v1/gp-requests/{gpRequest}/copy

Creates a new Pending request from the rejected medicines.

**Access:** staff session with `gp_requests.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `allow_repeats` | boolean | no | as for a new request |

**Response `201`**: `data.gp_requests` is a list of saved requests.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `WRONG_STATUS`, `PATIENT_INACTIVE`, `PATIENT_ERD` or `MEDICINE_ALREADY_REQUESTED`.

## Sending

### POST /api/v1/gp-requests/{gpRequest}/send

Puts one email to the GP in the queue. The status changes to `sent` when the mail server accepts it, or to `email_failed` after 3 tries in 15 minutes. Until then `is_being_sent` is `true`: ask for the request again every few seconds.

**Access:** staff session with `gp_requests.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |

**Response `202`**: `data.gp_request` is a saved request, still with its old status.

**Errors:** `401`, `403`, `404`, `422` when the source, an active surgery or an nhs.net address is missing, and `409` with `VERSION_CONFLICT`, `EMAIL_BEING_SENT`, `WRONG_STATUS`, `PATIENT_INACTIVE`, `PATIENT_ERD` or `GP_EMAIL_NOT_SET_UP`.

### POST /api/v1/gp-requests/{gpRequest}/mark-sent

Records that staff sent the request on the GP's website. Medspoint sends nothing.

**Access:** staff session with `gp_requests.edit`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |
| `sent_on` | string | yes | `YYYY-MM-DD`, from the day of the request to today |
| `portal_reference` | string | no | max 60 |
| `note` | string | no | max 500 |

**Response `200`**: `data.gp_request` is a saved request.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `VERSION_CONFLICT`, `EMAIL_BEING_SENT`, `WRONG_STATUS`, `PATIENT_INACTIVE` or `PATIENT_ERD`.

### GET /api/v1/gp-requests/{gpRequest}/sends

Returns every send, newest first, with the exact text of each email.

**Access:** staff session with `gp_requests.view`. **Rate limit:** 120 per minute.

**Response `200`**: `data.sends` is a list. Each has the fields of `last_send` above, and `message_text`, which is `null` for the GP online portal.

- `result` is `queued`, `sent` or `failed`.
- `failure_reason` is `address_refused`, `server_unavailable`, `not_set_up`, `result_unknown` (sending stopped halfway, so the GP may have the email) or `timed_out`.

**Errors:** `401`, `403`, `404`.

## Decision

### PUT /api/v1/gp-requests/{gpRequest}/decision

Saves the GP's answer for all medicines, or corrects a saved one. The server works out the status. The history keeps the old decision. If other medicines are rejected than before, the patient must be told again.

**Access:** staff session with `gp_requests.decide`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |
| `reply_date` | string | yes | `YYYY-MM-DD`, from the date sent to today |
| `reply_channel` | string | yes | `nhsmail`, `gp_portal`, `rxweb` or `phone` |
| `note` | string | no | max 500 |
| `items` | array | yes | every medicine of the request, once |
| `items.*.id` | string | yes | ID of the medicine in this request (`items.*.id`, not `medicine_id`) |
| `items.*.decision` | string | yes | `approved` or `rejected` |
| `items.*.reason` | string | when rejected | max 200 |

**Response `200`**: `data.gp_request` is a saved request.

**Errors:** `401`, `403`, `404`, `422` with nothing saved, and `409` with `VERSION_CONFLICT`, `WRONG_STATUS`, or `ORDER_ENTERED` when an order was already entered for this request.

### POST /api/v1/gp-requests/{gpRequest}/patient-told

Records that staff told the patient about the rejected medicines.

**Access:** staff session with `gp_requests.decide`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |

**Response `200`**: `data.gp_request` is a saved request.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `VERSION_CONFLICT` or `WRONG_STATUS`, also when the patient was already told.
