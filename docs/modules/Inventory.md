# Inventory

Shows the stock of each medicine by batch, keeps a history of every change, and works out what repeat patients need and what to order. See [API.md](../API.md) for the session cookie, headers and error formats.

The safety buffer is saved with [PUT /api/v1/inventory/settings](#put-apiv1inventorysettings). The other numbers come from `backend/config/inventory.php`.

## Rules for every endpoint here

- **Unit:** every quantity is in the `unit` of the medicine, such as tablets. Orders use the same unit. Only the demand is in boxes.
- **Batches:** stock is kept by batch number and expiry date. A batch can be used on its expiry date, and not after it. `stock_quantity` leaves out expired batches. Stock from before batches were recorded has an empty `batch_number` and no `expires_on`.
- **History:** every change adds a movement. Movements are never changed or deleted.
- **Same form twice:** `request_id` is a UUID that the form makes once. Sending it again saves nothing and returns the medicine. With other values it gives `409` with `code` `REQUEST_ID_USED`.
- **Dispensing** takes stock through [Finish dispensing](Orders.md), not here.
- **Privacy:** only `patients-due` names patients. An NHS number in `note` or `reference` is refused with `422`.
- **Dates** are `YYYY-MM-DD`, and "today" is the date in the UK. Times are in UTC.
- **Limits:** 120 requests per minute for each person. Requests that save something are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

"Saved medicine" below is `data.medicine` as in [GET /api/v1/inventory/{medicine}](#get-apiv1inventorymedicine). After a change, `data.is_no_longer_low` is there too: `true` when the medicine was low before and is not now.

## What repeat patients need

`demand` and `forecast` count whole boxes. `demand` always looks 14 days ahead and decides the status. `forecast` has the days that were asked for, and is `null` in other answers.

- **Who is due:** for each patient and medicine, the newest supply that was dispensed. It counts when its order is `repeat` or `erd`, the patient is active, and it ends in the days ahead. A supply that ended up to 14 days ago still counts. A linked record counts as its main one.
- `boxes`: each patient's quantity divided by `box_size` and rounded up, then added up.
- `buffer`: `boxes` times the safety buffer, rounded up. `total` is both together.
- `to_order`: `total` minus the whole boxes in stock, and never below 0. It does not know about stock that is on its way. It is 0 for an inactive medicine.

Only patients with an order in Medspoint can be counted, and each once, also when two supplies fall within the days.

| Status | Meaning |
| --- | --- |
| `low` | Fewer whole boxes than `demand.total`. Equal is enough |
| `no_pack_size` | `box_size` is not known, so `demand` and `forecast` are `null` |
| `in_stock` | Enough |
| `no_stock` | Nothing to dispense, and nothing to order |

## Looking

### GET /api/v1/inventory

Returns a page of 25 medicines. An inactive medicine is listed only while it has stock. Low ones come first, then the largest `demand.total`.

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `search` | string | no | max 120, a part of the name and strength, the product name or the product code |
| `status` | string | no | a status, `expired` or `expiring_soon` (within 90 days) |
| `page` | integer | no | 1 or more |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "medicines": [],
    "counts": { "all": 24, "low": 5 },
    "safety_buffer_percent": 20,
    "meta": { "page": 1, "per_page": 25, "total": 24, "last_page": 1 }
  }
}
```

Each of `medicines` is a saved medicine. `counts` does not follow the search and status.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/inventory/forecast

The same medicines and order as the list, with `forecast` filled in.

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `days` | integer | yes | 7, 14, 15 or 30 |
| `page` | integer | no | 1 or more |

**Response `200`**: as `GET /api/v1/inventory`.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/inventory/alerts

Returns how many medicines are low.

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{ "success": true, "message": "", "data": { "count": 3 } }
```

**Errors:** `401`, `403`.

### GET /api/v1/inventory/settings

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "settings": { "safety_buffer_percent": 20, "safety_buffer_choices": [15, 16, 17, 18, 19, 20], "low_stock_days": 14, "updated_by": null, "updated_at": null }
  }
}
```

**Errors:** `401`, `403`.

### GET /api/v1/inventory/{medicine}

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "medicine": {
      "id": "019b7400-0000-7000-8000-000000000010",
      "product_code": "MD-3001",
      "label": "Atorvastatin 20 mg",
      "product_name": "Atorvastatin 20 mg tablets",
      "is_shared": false,
      "unit": "tablets",
      "pack_size": 28,
      "box_size": 28,
      "is_active": true,
      "stock_quantity": 3360,
      "expired_quantity": 0,
      "expiring_quantity": 0,
      "status": "low",
      "demand": { "days": 14, "patients": 262, "boxes": 262, "buffer": 53, "total": 315, "to_order": 195 },
      "forecast": null,
      "last_change": { "on": "2027-01-01", "by": "Test Staff" },
      "batches": [
        { "id": "019b7400-0000-7000-8000-000000000070", "batch_number": "AB123", "expires_on": "2027-12-31", "quantity": 3360, "is_expired": false, "expires_soon": false }
      ]
    },
    "safety_buffer_percent": 20
  }
}
```

- `stock_quantity`, `expired_quantity` and `expiring_quantity` are in the `unit`. `box_size` is how many of the unit are in one box: the pack size, or 1 for a medicine that is counted in packs.
- `is_shared` is `true` in the lists when another medicine has the same name and strength, so that the product must be shown too. It is always `false` here.
- `batches` has the ones with stock, expired ones included.
- `last_change` is `null` without a history. `by` is `null` for a change by Medspoint itself.

**Errors:** `401`, `403`, `404`.

### GET /api/v1/inventory/{medicine}/patients-due

Returns a page of 25 patients behind the forecast of one medicine, earliest date first. This is the only answer in this module that names patients.

**Access:** staff session with both `inventory.view` and `patients.view`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `days` | integer | yes | 7, 14, 15 or 30 |
| `page` | integer | no | 1 or more |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "medicine": {},
    "patients": [
      { "id": "019b7400-0000-7000-8000-000000000020", "patient_code": "PT-1001", "full_name": "Test Patient", "boxes": 1, "due_on": "2027-01-04", "is_overdue": false }
    ],
    "meta": { "page": 1, "per_page": 25, "total": 1, "last_page": 1 }
  }
}
```

`medicine` is a saved medicine with its `forecast`. `boxes` is `null` without a pack size.

**Errors:** `401`, `403`, `404`, `422`.

### GET /api/v1/inventory/{medicine}/movements

Returns a page of 25 changes. The one that was typed in last comes first, whatever its date.

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `kind` | string | no | `opening`, `stock_in`, `dispensed`, `stock_out`, `adjustment` or `batch_corrected` |
| `from` | string | no | `YYYY-MM-DD` |
| `to` | string | no | `YYYY-MM-DD`, this day included, not before `from` |
| `page` | integer | no | 1 or more |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "movements": [
      {
        "id": 812,
        "kind": "dispensed",
        "quantity_change": -30,
        "stock_after": 70,
        "batch_number": "AB123",
        "reason": null,
        "reference": null,
        "note": null,
        "order": { "id": "019b7400-0000-7000-8000-000000000040", "order_code": "ORD-1256" },
        "done_by": "Test Staff",
        "happened_on": "2027-01-01",
        "created_at": "2027-01-01T10:00:00+00:00"
      }
    ],
    "meta": { "page": 1, "per_page": 25, "total": 1, "last_page": 1 }
  }
}
```

`happened_on` is the UK day that staff chose, and `from` and `to` use it. `created_at` is when it was typed in. `stock_after` counts expired batches too. `done_by` is `null` for `opening`. Orders from before batches were recorded have no `batch_number`, and their `stock_after` does not follow on, because manual changes were not recorded then.

**Errors:** `401`, `403`, `404`, `422`.

## Changing stock

### POST /api/v1/inventory/{medicine}/stock-in

Adds stock that arrived. A batch number that the medicine already has gets the quantity added.

**Access:** staff session with `inventory.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `quantity` | integer | yes | 1 to 1000000, which is also the most stock for a medicine |
| `batch_number` | string | yes | max 50, saved in capitals |
| `expires_on` | string | yes | `YYYY-MM-DD`, today or later. The same as before for a known batch |
| `reference` | string | no | max 60, such as a delivery note number |
| `note` | string | no | max 500 |
| `happened_on` | string | yes | `YYYY-MM-DD`, today or up to 30 days back |
| `request_id` | string | yes | uuid |

**Response `200`**: saved medicine.

**Errors:** `401`, `403`, `404`, `409` with `REQUEST_ID_USED`, `422`.

### POST /api/v1/inventory/{medicine}/stock-out

Removes stock that leaves without an order.

**Access:** staff session with `inventory.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `batch_id` | string | yes | uuid of a batch of this medicine, also an expired one |
| `quantity` | integer | yes | 1 or more, not more than the batch has |
| `reason` | string | yes | `expired`, `damaged`, `returned_to_supplier` or `other` |
| `note` | string | for `other` | max 500 |
| `happened_on` | string | yes | `YYYY-MM-DD`, today or up to 30 days back |
| `request_id` | string | yes | uuid |

**Response `200`**: saved medicine.

**Errors:** `401`, `403`, `404`, `409` with `REQUEST_ID_USED`, `422`.

### POST /api/v1/inventory/{medicine}/adjustments

Saves the counted stock of a batch. The server works out the difference.

**Access:** staff session with `inventory.adjust`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `batch_id` | string | yes | uuid of a batch of this medicine |
| `counted_quantity` | integer | yes | 0 or more, and another number than now |
| `seen_quantity` | integer | yes | the number that the person saw before |
| `reason` | string | yes | `count`, `entry_mistake` or `other` |
| `note` | string | for `other` | max 500 |
| `happened_on` | string | yes | `YYYY-MM-DD`, today or up to 30 days back |
| `request_id` | string | yes | uuid |

**Response `200`**: saved medicine.

**Errors:** `401`, `403`, `404`, `422`, and `409` with `REQUEST_ID_USED`, or with `STOCK_CHANGED` when the batch changed in the meantime. The number is now in `errors.quantity`.

### PATCH /api/v1/inventory/{medicine}/batches/{batch}

Corrects the number and expiry date of a batch, such as after a typing mistake. The history keeps the old ones.

**Access:** staff session with `inventory.adjust`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `batch_number` | string | yes | max 50, not used by another batch of this medicine |
| `expires_on` | string | yes | `YYYY-MM-DD`. A date that has passed is allowed |

**Response `200`**: saved medicine.

**Errors:** `401`, `403`, `404`, `422`.

### PUT /api/v1/inventory/settings

Sets the safety buffer. Every demand uses it at once.

**Access:** staff session with `inventory.adjust`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `safety_buffer_percent` | integer | yes | 15 to 20 |

**Response `200`**: as `GET /api/v1/inventory/settings`.

**Errors:** `401`, `403`, `422`.
