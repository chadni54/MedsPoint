# Inventory

Shows the stock of each medicine by batch, keeps a history of every change, and estimates when a medicine runs out. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/inventory.php`.

## Rules for every endpoint here

- **Unit:** every quantity is in the `unit` of the medicine, such as tablets. Orders use the same unit. `pack_size` only helps staff to type packs.
- **Batches:** stock is kept by batch number and expiry date. A batch can be used on its expiry date, and not after it. `stock_quantity` leaves out expired batches. Stock from before batches were recorded has an empty `batch_number` and no `expires_on`.
- **History:** every change adds a movement. Movements are never changed or deleted.
- **Same form twice:** `request_id` is a UUID that the form makes once. Sending it again saves nothing and returns the medicine. With other values it gives `409` with `code` `REQUEST_ID_USED`.
- **Dispensing** takes stock through [Finish dispensing](Orders.md), not here.
- **Privacy:** nothing here names a patient. An NHS number in `note` or `reference` is refused with `422`.
- **Dates** are `YYYY-MM-DD`, and "today" is the date in the UK. Times are in UTC.
- **Limits:** 120 requests per minute for each person. Requests that save something are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

"Saved medicine" below is `data.medicine` as in [GET /api/v1/inventory/{medicine}](#get-apiv1inventorymedicine).

`state` is the first that fits. It is worked out when it is read:

| State | Meaning | Alert |
| --- | --- | --- |
| `out_of_stock` | Nothing that can be dispensed | yes |
| `below_minimum` | Below `minimum_stock` | yes |
| `reorder` | At or below `reorder_level` | yes |
| `runs_out_soon` | 7 days left or fewer | yes |
| `levels_not_set` | No `reorder_level` | no |
| `in_stock` | None of these | no |

An inactive medicine has no alert, and is listed only while it has stock.

## Looking

### GET /api/v1/inventory

Returns a page of 25 medicines. Alerts come first, then the ones that run out first.

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `search` | string | no | max 120, a part of the name and strength, or of the product name |
| `view` | string | no | `attention` (an alert or expired stock), `expired`, `expiring_soon` (within 90 days) or a state |
| `page` | integer | no | 1 or more |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "medicines": [],
    "counts": { "all": 2, "attention": 1, "expired": 0, "expiring_soon": 0, "out_of_stock": 1, "below_minimum": 0, "reorder": 0, "runs_out_soon": 0, "levels_not_set": 0, "in_stock": 1 },
    "meta": { "page": 1, "per_page": 25, "total": 2, "last_page": 1 }
  }
}
```

Each of `medicines` is a saved medicine. `counts` follows `search`, not `view`.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/inventory/alerts

Returns how many medicines have an alert or expired stock.

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{ "success": true, "message": "", "data": { "count": 3 } }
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
      "product_code": "MED-1002",
      "name": "Paracetamol",
      "strength": "500 mg",
      "label": "Paracetamol 500 mg (Panadol, tablet)",
      "unit": "tablets",
      "pack_size": 28,
      "is_active": true,
      "stock_quantity": 100,
      "expired_quantity": 0,
      "expiring_quantity": 0,
      "minimum_stock": 20,
      "reorder_level": 90,
      "state": "in_stock",
      "is_alert": false,
      "waiting_quantity": 40,
      "forecast": {
        "history_days": 30,
        "average_daily_use": 10,
        "days_left": 10,
        "runs_out_on": "2027-01-11",
        "projected_demand": 300,
        "cover_days": 30,
        "suggested_quantity": 220,
        "missing_reason": null
      },
      "batches": [
        { "id": "019b7400-0000-7000-8000-000000000070", "batch_number": "AB123", "expires_on": "2027-12-31", "quantity": 100, "is_expired": false, "expires_soon": false }
      ]
    }
  }
}
```

- `batches` has the ones with stock, expired ones included.
- `waiting_quantity` is what orders that are not dispensed yet need. It is not taken from `stock_quantity`.
- `average_daily_use` is what was dispensed in the last 30 days until yesterday, divided by those days. Stock out and adjustments do not count.
- `runs_out_on` is the first day that the stock may not cover.
- `projected_demand` is the larger of the use in `cover_days` and `waiting_quantity`. `suggested_quantity` is this plus `minimum_stock`, minus the stock. It does not know about stock that is on its way. It is `null` for an inactive medicine.
- Without a forecast, `missing_reason` is `not_enough_history` (fewer than 14 days) or `no_usage`, and the estimates are `null`.

**Errors:** `401`, `403`, `404`.

### GET /api/v1/inventory/{medicine}/movements

Returns a page of 25 changes, newest first.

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
        "created_at": "2027-01-01T10:00:00+00:00"
      }
    ],
    "meta": { "page": 1, "per_page": 25, "total": 1, "last_page": 1 }
  }
}
```

`stock_after` counts expired batches too. `done_by` is `null` for `opening`. Orders from before batches were recorded have no `batch_number`, and their `stock_after` does not follow on, because manual changes were not recorded then.

**Errors:** `401`, `403`, `404`, `422`.

### GET /api/v1/inventory/{medicine}/usage

Returns what was dispensed in each period, oldest first. Periods without use are included, and today is too.

**Access:** staff session with `inventory.view`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `by` | string | no | `day` (30 days, the default) or `week` (12 weeks that end today) |

**Response `200`**

```json
{ "success": true, "message": "", "data": { "usage": [{ "from": "2027-01-01", "to": "2027-01-01", "quantity": 30 }] } }
```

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

### PUT /api/v1/inventory/{medicine}/levels

Sets the levels that start an alert.

**Access:** staff session with `inventory.adjust`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `minimum_stock` | integer or null | yes | 0 to 1000000. `null` empties it |
| `reorder_level` | integer or null | yes | 0 to 1000000, not below `minimum_stock`. `null` empties it |

**Response `200`**: saved medicine.

**Errors:** `401`, `403`, `404`, `422`.
