# Delivery history

Every delivery with its rider, last status and all steps. It only reads. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/delivery_history.php`.

## Rules for every endpoint here

- **Nothing can be changed or deleted here.**
- **No addresses, contact numbers, NHS numbers or neighbour names** in any answer.
- **Photos** are not saved yet. They need the rider app.
- **Limits:** 120 requests per minute for each person.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

## Delivery history

### POST /api/v1/delivery-history/search

Returns one page of deliveries, 25 on a page. The newest delivery date comes first, then the last update. It is a `POST` so that names stay out of web addresses.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `search` | string | no | max 120. Part of a request ID, order ID, or patient name or ID |
| `rider_id` | string | no | uuid. Finds every delivery that this rider has or had, also when another rider has it now |
| `status` | string | no | a status of [Deliveries](Deliveries.md). `delivered` also finds `delivered_to_neighbour` |
| `type` | string | no | `normal` or `same_day` |
| `days` | integer | no | 7, 30, 90 or 365 days back from today, for the delivery date. 30 without it. `null` is every date, and the only way to see later ones |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "Success",
  "data": {
    "deliveries": [
      {
        "id": "019b7400-0000-7000-8000-000000000070",
        "request_code": "DR-1001",
        "status": "delivered",
        "status_changed_at": "2026-12-22T09:55:00+00:00",
        "patient": { "id": "019b7400-0000-7000-8000-000000000010", "patient_code": "PT-1001", "full_name": "Ann Example" },
        "order": { "id": "019b7400-0000-7000-8000-000000000060", "order_code": "ORD-1001" },
        "rider": { "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house" },
        "delivery_type": "normal",
        "delivery_date": "2026-12-22"
      }
    ],
    "riders": [{ "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house" }],
    "meta": { "page": 1, "per_page": 25, "total": 128, "last_page": 6 }
  }
}
```

- `rider` has the delivery, or had it last. `null` without one.
- `riders` is for the filter: everyone who had a delivery.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/delivery-history/{delivery}

Returns one delivery with its status history.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

**Response `200`:** `data.delivery` has the fields of the list, and also `slot`, `first_attempt_on` (the day of the first failed attempt, or `null`), `package`, `medicines` and `history`:

```json
[
  { "kind": "out_for_delivery", "at": "2026-12-22T08:50:00+00:00", "person": "Sam Carter" },
  { "kind": "failed", "at": "2026-12-22T10:20:00+00:00", "person": "Sam Carter", "reason": "no_one_home", "comment": "Rang twice", "recorded_by": "Ella Brooks" },
  { "kind": "rescheduled", "at": "2026-12-22T10:40:00+00:00", "person": "Ella Brooks", "for_date": "2026-12-23", "new_rider": "Leila Hassan" }
]
```

- `medicines` is left out for people without `orders.view`.
- `history` is in the order in which things were saved, oldest first. `at` of a failed attempt is when it was made, so it can be earlier than the line before it.
- `kind`: `received`, `packed`, `scheduled`, `rider_assigned`, `reassigned`, `rider_cancelled`, `unassigned` (the date changed), `out_for_delivery`, `failed`, `rescheduled`, `return_started`, `brought_back`, `returned`, `delivered`, `delivered_to_neighbour` and `cancelled`.
- `person` of `rider_assigned` and `reassigned` is the rider, not who assigned.
- These are only there when they have a value: `reason`, `comment`, `recorded_by`, `for_date`, `new_rider` and `door`.

**Errors:** `401`, `403`, `404`.
