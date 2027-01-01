# Packages

A package is one dispensed order, packed and marked with a barcode. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/packages.php`.

## Rules for every endpoint here

- **No endpoint accepts a status.** The status is worked out from the order, so the two always agree.
- **The package and the `packed` status of the order are saved together.** One order has one package.
- **Barcodes** are text, so leading zeros stay. They are saved in capitals. Two packages never have the same one.
- **Packages are never deleted.**
- **NHS number:** returned only with one package, and masked without `patients.view_nhs_number`.
- **Limits:** 120 requests per minute for each person. Requests that change something are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

| Status | Order | Tab |
| --- | --- | --- |
| `to_pack` | `dispensing`, with `dispensed_at`. There is no package yet | `to_pack` |
| `ready` | `packed` | `ready` |
| `out_for_delivery` | `out_for_delivery` | `out_for_delivery` |
| `failed` | `failed` | `out_for_delivery` |
| `delivered` | `delivered` | `delivered` |

"Saved package" below means:

```json
{
  "id": "019b7400-0000-7000-8000-000000000080",
  "package_code": "PK-1001",
  "order_id": "019b7400-0000-7000-8000-000000000040",
  "barcode": "7805001"
}
```

## Packages

### POST /api/v1/packages/search

Lists orders to pack and packages, 25 on a page, with the number in each tab. Orders to pack come first, the oldest at the top, and then the newest package. It is a `POST` so that a typed patient name is not in the web address or the server's access log.

**Access:** staff session with `packages.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `tab` | string | no | `to_pack`, `ready`, `out_for_delivery` or `delivered`. All without it |
| `status` | string | no | one of the five statuses |
| `search` | string | no | max 120. Part of the package ID, order ID, patient name or ID, or a whole barcode |
| `days` | integer | no | `7`, `30`, `90` or `365`. `30` when it is left out, every date when it is `null`. It hides only delivered packages |
| `order_id` | string | no | uuid |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "packages": [
      {
        "id": "019b7400-0000-7000-8000-000000000080",
        "package_code": "PK-1001",
        "order": { "id": "019b7400-0000-7000-8000-000000000040", "order_code": "ORD-1256" },
        "patient": { "id": "019b7400-0000-7000-8000-000000000001", "full_name": "Test Patient" },
        "delivery": { "id": "019b7400-0000-7000-8000-000000000070", "request_code": "DR-1001" },
        "status": "ready",
        "ready_at": "2026-12-22T12:05:00+00:00"
      }
    ],
    "counts": { "all": 51, "to_pack": 1, "ready": 8, "out_for_delivery": 5, "delivered": 37 },
    "meta": { "page": 1, "per_page": 25, "total": 51, "last_page": 3 }
  }
}
```

- For `to_pack`, `id`, `package_code`, `delivery` and `ready_at` are `null`. Use the order ID as the key.
- `delivery` is the newest delivery request of the order that is not cancelled, or `null`.
- `counts` follows `days`, but not `tab`, `status` or `search`.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/packages/{package}

Returns one package.

**Access:** staff session with `packages.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "package": {
      "id": "019b7400-0000-7000-8000-000000000080",
      "package_code": "PK-1001",
      "status": "ready",
      "barcode": "7805001",
      "ready_at": "2026-12-22T12:05:00+00:00",
      "packed_by": "Test Staff",
      "patient": {
        "id": "019b7400-0000-7000-8000-000000000001",
        "patient_code": "PT-1001",
        "full_name": "Test Patient",
        "mobile": "+447700900123",
        "nhs_number": "******0018"
      },
      "order": { "id": "019b7400-0000-7000-8000-000000000040", "order_code": "ORD-1256", "rxweb_order_ref": "RX-ORD-0001" },
      "medicines": [{ "id": "019b7400-0000-7000-8000-000000000041", "label": "Amlodipine 5 mg (Istin, tablet)", "quantity_label": "30 tablets" }],
      "delivery": { "id": "019b7400-0000-7000-8000-000000000070", "request_code": "DR-1001", "delivery_date": "2026-12-28", "status": "scheduled" },
      "events": [
        { "event": "packed", "done_by": "Test Staff", "created_at": "2026-12-22T12:05:00+00:00" },
        { "event": "barcode_changed", "done_by": "Test Staff", "created_at": "2026-12-22T12:10:00+00:00", "old_barcode": "7805000" }
      ],
      "next_reminder_on": "2027-01-12"
    }
  }
}
```

- `events` are the events of the order, oldest first.
- `next_reminder_on` is `null` without a reminder, or without `reminders.view`.

**Errors:** `401`, `403`, `404`.

### GET /api/v1/packages/form/{order}

Returns what must go into the package of an order.

**Access:** staff session with `orders.dispense`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "form": {
      "order": {
        "id": "019b7400-0000-7000-8000-000000000040",
        "order_code": "ORD-1256",
        "rxweb_order_ref": "RX-ORD-0001",
        "dispensed_at": "2026-12-22T11:42:00+00:00"
      },
      "patient": { "id": "019b7400-0000-7000-8000-000000000001", "patient_code": "PT-1001", "full_name": "Test Patient" },
      "medicines": [{ "id": "019b7400-0000-7000-8000-000000000041", "label": "Amlodipine 5 mg (Istin, tablet)", "quantity_label": "30 tablets" }]
    }
  }
}
```

**Errors:** `401`, `403`, `404`, and `409` with `NOT_DISPENSED` or `WRONG_STATUS`.

### POST /api/v1/packages

Packs an order. The order becomes `packed`.

**Access:** staff session with `orders.dispense`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `order_id` | string | yes | uuid of an order with finished dispensing |
| `item_ids` | array | yes | the ID of every medicine of the order, each once |
| `barcode` | string | yes | 4 to 50 letters, digits or hyphens. Not on another package, and without the patient's NHS number |

**Response `201`:** `message` "Package PK-1001 is ready", and the saved package in `data.package`.

**Errors:** `401`, `403`, `404`, `409` with `NOT_DISPENSED` or `WRONG_STATUS`, and `422`.

### PUT /api/v1/packages/{package}/barcode

Changes a wrong or damaged barcode of a `ready` package. The old one stays in the history.

**Access:** staff session with `orders.dispense`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `barcode` | string | yes | as for a new package |

**Response `200`:** `message` "Barcode of PK-1001 saved", and the saved package in `data.package`.

**Errors:** `401`, `403`, `404`, `409` with `WRONG_STATUS`, and `422`.
