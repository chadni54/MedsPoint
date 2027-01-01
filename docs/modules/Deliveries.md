# Deliveries

A delivery request sends one packed order to one address on one date. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/deliveries.php`.

## Rules for every endpoint here

- **Riders, time slots and lists** are only read here. [Schedule](Schedule.md) and [Delivery lists](DeliveryLists.md) set them.
- **Status:** no endpoint accepts a status. A step that does not fit gives `409` with `code` `WRONG_STATUS`.
- **The order stays `packed`** when a request is created or cancelled.
- **Own address and note:** they belong to the request only. Later changes to the patient do not change them, and they do not change the patient.
- **Requests are never deleted.** Each step is kept with its time and person.
- **NHS number:** returned with one request and with the form, masked without `patients.view_nhs_number`. Never in the list. In a text field it is refused with `422`.
- **Dates** are `YYYY-MM-DD`, and "today" is the date in the UK. Times are in UTC.
- **Limits:** 120 requests per minute for each person. Requests that change something are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

| Status | Meaning | Open |
| --- | --- | --- |
| `scheduled` | Created, without a rider. It can be edited or cancelled | yes |
| `rider_assigned` | It has a rider. Set by [Schedule](Schedule.md) | yes |
| `out_for_delivery` | Set by the rider app, which is not built yet | yes |
| `delivered`, `delivered_to_neighbour` | Set by the rider app | no |
| `failed` | Set by [Failed deliveries](FailedDeliveries.md) | no |
| `returned` | Set by [Returns](Returns.md) | no |
| `cancelled` | Stopped by staff | no |

One order has at most one open request. After a cancelled one, it can get a new request. A failed one is [rescheduled](FailedDeliveries.md) and keeps its DR number.

"Saved request" below means:

```json
{
  "id": "019b7400-0000-7000-8000-000000000070",
  "request_code": "DR-1001",
  "patient_id": "019b7400-0000-7000-8000-000000000001",
  "status": "scheduled",
  "version": 1
}
```

## Delivery requests

### POST /api/v1/deliveries/search

Lists delivery requests, 25 on a page, with the number of requests in each tab. The newest are first. It is a `POST` so that a typed patient name is not in the web address or the server's access log.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `search` | string | no | max 120. Part of the request ID, order ID, patient name or ID, or phone number |
| `tab` | string | no | `scheduled`, `rider_assigned`, `out_for_delivery`, `delivered` (with `delivered_to_neighbour`) or `failed` (with `returned`). All without it |
| `status` | string | no | one of the eight statuses |
| `type` | string | no | `normal` or `same_day` |
| `period` | string | no | `today`, `tomorrow`, `week` (today and the next 6 days) or `passed` (open, with an earlier date) |
| `only_open` | boolean | no | |
| `patient_id` | string | no | uuid. Includes the requests of linked records |
| `order_id` | string | no | uuid |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "deliveries": [
      {
        "id": "019b7400-0000-7000-8000-000000000070",
        "request_code": "DR-1001",
        "patient": { "id": "019b7400-0000-7000-8000-000000000001", "patient_code": "PT-1001", "full_name": "Test Patient" },
        "order": { "id": "019b7400-0000-7000-8000-000000000040", "order_code": "ORD-1256" },
        "delivery_type": "normal",
        "delivery_date": "2026-12-28",
        "has_passed": false,
        "status": "scheduled",
        "status_changed_at": "2026-12-22T11:15:00+00:00",
        "version": 1,
        "delivery_list": { "id": "019b7400-0000-7000-8000-0000000000a0", "list_code": "DL-101" },
        "slot": { "from": "09:00", "to": "13:00" },
        "rider": null,
        "assigned_at": null,
        "rider_cancelled": { "rider": "Sam Carter", "reason": "Vehicle problem", "cancelled_at": "2026-12-22T12:40:00+00:00" },
        "note": "Ring the side door",
        "created_at": "2026-12-22T11:15:00+00:00",
        "updated_at": "2026-12-22T11:15:00+00:00"
      }
    ],
    "counts": { "all": 51, "scheduled": 4, "rider_assigned": 4, "out_for_delivery": 4, "delivered": 36, "failed": 2 },
    "meta": { "page": 1, "per_page": 25, "total": 51, "last_page": 3 }
  }
}
```

- `has_passed` is `true` for an open request with a date before today.
- `delivery_list`, `slot`, `rider` and `assigned_at` are `null` until they are set. `rider` has `id`, `rider_code`, `full_name` and `rider_type`.
- `rider_cancelled` is `null`, unless the last rider cancelled and nobody else has the delivery yet. The status is `scheduled` then.
- `counts` follows the other filters, but not `tab`, `status` or `search`. `all` includes cancelled requests, so it can be more than the sum.

**Errors:** `401`, `403`, `404` unknown patient, `422`.

### GET /api/v1/deliveries/{delivery}

Returns one request with its history.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "delivery": {
      "id": "019b7400-0000-7000-8000-000000000070",
      "request_code": "DR-1001",
      "status": "scheduled",
      "status_changed_at": "2026-12-22T11:15:00+00:00",
      "version": 2,
      "patient": {
        "id": "019b7400-0000-7000-8000-000000000001",
        "patient_code": "PT-1001",
        "full_name": "Test Patient",
        "mobile": "+447700900123",
        "nhs_number": "******0018"
      },
      "order": {
        "id": "019b7400-0000-7000-8000-000000000040",
        "order_code": "ORD-1256",
        "status": "packed",
        "rxweb_order_ref": "RX-ORD-0001",
        "entered_at": "2026-12-22T10:05:00+00:00",
        "entered_by": "Test Staff"
      },
      "package": { "id": "019b7400-0000-7000-8000-000000000080", "package_code": "PK-1001", "ready_at": "2026-12-22T11:10:00+00:00" },
      "address": "1 Test Street, Manchester",
      "postcode": "M1 1AE",
      "delivery_type": "normal",
      "delivery_date": "2026-12-28",
      "has_passed": false,
      "delivery_list": null,
      "slot": { "from": "09:00", "to": "13:00" },
      "assignments": [
        {
          "rider": { "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house" },
          "assigned_at": "2026-12-22T12:20:00+00:00",
          "assigned_by": "Test Staff",
          "ended_at": "2026-12-22T12:40:00+00:00",
          "end_kind": "rider_cancelled",
          "end_reason": "Vehicle problem",
          "ended_by": "Sam Carter"
        }
      ],
      "neighbour_name": null,
      "neighbour_door": null,
      "note": "Ring the side door",
      "cancel_reason": null,
      "created_by": "Test Staff",
      "created_at": "2026-12-22T11:15:00+00:00",
      "events": [
        { "event": "created", "changed_fields": [], "done_by": "Test Staff", "created_at": "2026-12-22T11:15:00+00:00" },
        { "event": "edited", "changed_fields": ["delivery_date"], "done_by": "Test Staff", "created_at": "2026-12-22T11:20:00+00:00" }
      ],
      "next_reminder_on": "2027-01-12"
    }
  }
}
```

- `event` is `created`, `edited`, `cancelled`, `listed`, `unlisted`, `rider_assigned`, `reassigned`, `rider_cancelled` or `unassigned`.
- `assignments` has every rider, oldest first. The last one has the delivery while its `ended_at` is `null`. `end_kind` is `reassigned`, `rider_cancelled`, `date_changed` or `rescheduled`.
- `failures` has every failed attempt, oldest first: `id`, `reason` and `attempted_at`.
- `next_reminder_on` is `null` without a reminder, or without `reminders.view`.

**Errors:** `401`, `403`, `404`.

### GET /api/v1/deliveries/form/{patient}

Returns what staff can choose from on the form of one patient. The ID of a linked record gives its main record. It also works for an inactive patient, so that an open request can be edited.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "form": {
      "patient": {
        "id": "019b7400-0000-7000-8000-000000000001",
        "patient_code": "PT-1001",
        "full_name": "Test Patient",
        "mobile": "+447700900123",
        "delivery_note": "Ring the side door",
        "nhs_number": "******0018",
        "status": "active"
      },
      "addresses": [
        { "id": "019b7400-0000-7000-8000-000000000005", "address": "1 Test Street, Manchester", "postcode": "M1 1AE", "label": null, "is_primary": true }
      ],
      "orders": [
        {
          "id": "019b7400-0000-7000-8000-000000000040",
          "order_code": "ORD-1256",
          "rxweb_order_ref": "RX-ORD-0001",
          "package_code": "PK-1001",
          "entered_at": "2026-12-22T10:05:00+00:00",
          "medicines": ["Amlodipine 5 mg (Istin, tablet)"]
        }
      ],
      "has_orders": true,
      "open_deliveries": [{ "id": "019b7400-0000-7000-8000-000000000071", "request_code": "DR-1000", "status": "scheduled" }],
      "dates": { "first": "2026-12-22", "last": "2027-02-20", "normal": "2026-12-26" }
    }
  }
}
```

- `orders`: with a package, `packed`, and without an open request.
- `medicines` is empty for people without `orders.view`.
- `has_orders` is `true` when the patient has any order, also one that is not packed.
- `dates`: the first and last date that are accepted, and the proposal for a normal delivery.

**Errors:** `401`, `403`, `404`.

### POST /api/v1/deliveries

Creates a request for a packed order. A linked record saves on its main record.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `patient_id` | string | yes | uuid of an active patient |
| `order_id` | string | yes | uuid. An order of this patient that is `packed`, with a package and without an open request |
| `address` | string | yes | max 250. It does not change the patient |
| `postcode` | string | yes | a UK postcode |
| `delivery_type` | string | yes | `normal` or `same_day` |
| `delivery_date` | string | for `normal` | from today to 60 days ahead. For `same_day` the server always uses today |
| `neighbour_name` | string | with `neighbour_door` | max 120 |
| `neighbour_door` | string | with `neighbour_name` | max 20 |
| `note` | string | no | max 250. Riders see it, so no medicine details |

**Response `201`:** `message` "Delivery request DR-1001 created and scheduled for 28/12/2026", and the saved request in `data.delivery`.

**Errors:** `401`, `403`, `404` unknown patient, `409` `PATIENT_INACTIVE`, `422`.

### PATCH /api/v1/deliveries/{delivery}

Edits a `scheduled` request. Send every field. The patient and order cannot change. Another type or date takes the request out of its delivery list and removes its time slot. With a rider, use [change-date](Schedule.md).

**Access:** staff session with `deliveries.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `address`, `postcode`, `delivery_type`, `delivery_date`, `neighbour_name`, `neighbour_door`, `note` | | | as for a new request. A field that is left out is emptied |

**Response `200`:** `message` "Delivery request DR-1001 saved", and the saved request in `data.delivery`.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` or `VERSION_CONFLICT`, `422`.

### POST /api/v1/deliveries/{delivery}/cancel

Cancels a `scheduled` request. The order stays packed, and the request leaves its delivery list.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `reason` | string | yes | max 250 |

**Response `200`:** `message` "Delivery request DR-1001 cancelled", and the saved request in `data.delivery`.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` or `VERSION_CONFLICT`, `422`.
