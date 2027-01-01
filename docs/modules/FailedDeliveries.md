# Failed deliveries

Shows attempts that riders could not complete. Staff deliver again on a new date, or start a [return](Returns.md). See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/failed_deliveries.php`.

## Rules for every endpoint here

- **One attempt is one record.** It keeps its date, time slot, address and rider when the delivery is rescheduled. Attempts are never deleted.
- **Rescheduling keeps the request** and its DR number. The order becomes `packed` again.
- **Nothing sets `out_for_delivery` yet.** The rider app will do it. Until then no failure can be recorded.
- **A rider records a failure only in the rider app**, which is not built yet. The endpoint here is for staff.
- **No medicines or NHS numbers** in any answer.
- **Nobody gets a message.** Staff tell the rider and the patient.
- **Times** in answers are in UTC. `attempt_date` and `attempt_time` are UK time.
- **Limits:** 120 requests per minute for each person. Changes are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

The status of an attempt is worked out. The first line that fits counts:

| Status | When | Reschedule | Return |
| --- | --- | --- | --- |
| `returning` | its package is on the way back | no | no |
| `rescheduled` | staff planned it again, also after a return | no | no |
| `returned` | its package is back. It is not in the list | yes | no |
| `needs_review` | none of these | yes | yes |

`reason` is `no_one_home`, `address_not_found`, `patient_moved`, `refused` or `other`.

## Failed deliveries

### POST /api/v1/failed-deliveries/search

Returns one page of attempts, 25 on a page. What needs review comes first, then the newest attempt. It is a `POST` so that names stay out of web addresses.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `tab` | string | no | `needs_review`, `rescheduled` or `returning`. All without it |
| `search` | string | no | max 120. Part of a request ID, patient name or ID, or rider name |
| `rider_id` | string | no | uuid of the rider who made the attempt |
| `reason` | string | no | as above |
| `days` | integer | no | 7, 30, 90 or 365. 30 without it, every date with `null`. It never hides `needs_review` and `returning` |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "Success",
  "data": {
    "failures": [
      {
        "id": "019b7400-0000-7000-8000-0000000000a0",
        "status": "needs_review",
        "delivery": { "id": "019b7400-0000-7000-8000-000000000070", "request_code": "DR-1001" },
        "patient": { "id": "019b7400-0000-7000-8000-000000000010", "patient_code": "PT-1001", "full_name": "Ann Example" },
        "rider": { "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house" },
        "reason": "no_one_home",
        "attempted_at": "2026-12-22T10:20:00+00:00"
      }
    ],
    "counts": { "all": 4, "needs_review": 2, "rescheduled": 1, "returning": 1 },
    "riders": [{ "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house" }],
    "meta": { "page": 1, "per_page": 25, "total": 4, "last_page": 1 }
  }
}
```

- `counts` follows the filters, but not `tab` or `search`.
- `riders` is for the filter: everyone with a failed attempt.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/failed-deliveries/form

Returns the deliveries that are out with a rider, for the form to record a failure.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 120 per minute.

**Response `200`:** `data.deliveries`, up to 200, each with `id`, `request_code`, `version`, `patient`, `rider` and `picked_up_at`.

**Errors:** `401`, `403`.

### GET /api/v1/failed-deliveries/{failure}

Returns one attempt.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

**Response `200`:** `data.failure` has the fields of the list, and:

| Field | Meaning |
| --- | --- |
| `comment` | What the rider said, or `null` |
| `recorded_by` | The staff member. `null` when the rider recorded it |
| `recorded_at` | When it was saved |
| `delivery_date`, `slot`, `address`, `postcode` | Of this attempt |
| `mobile` | The contact number of the patient |
| `delivery` | The request as it is now: `id`, `request_code`, `version`, `status`, `delivery_type`, `delivery_date`, `slot`, `address`, `postcode`, `note` and `rider` |
| `order` | `id`, `order_code` and `rxweb_order_ref` |
| `package` | `id` and `package_code` |
| `rescheduled` | `at` and `by`, or `null` |
| `return` | `id`, `started_at`, `confirmed_at` and `confirmed_by`, or `null` |
| `other_attempts` | Other failed attempts of the same request: `id`, `reason` and `attempted_at` |

**Errors:** `401`, `403`, `404`.

### POST /api/v1/failed-deliveries

Records a failed delivery for a rider who cannot do it in the app. The request and order become `failed`. The server takes the rider from the delivery.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `delivery_id` | string | yes | uuid of a request that is `out_for_delivery` |
| `version` | integer | yes | the `version` of the request that was read |
| `reason` | string | yes | as above |
| `attempt_date` | string | yes | `YYYY-MM-DD`, not in the future |
| `attempt_time` | string | yes | `HH:MM`, not in the future and not before the rider left |
| `comment` | string | for `other` | max 250, without an NHS number |

**Response `201`:** `message` "DR-1001 is recorded as failed", and `data.failure` with its `id`.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` or `VERSION_CONFLICT`, `422`.

### POST /api/v1/failed-deliveries/{failure}/reschedule

Plans the same request again with a rider. It leaves its delivery list. Also works for a same-day delivery, which keeps its type, and for a package that is back at the pharmacy.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` of the request that was read |
| `delivery_date` | string | yes | from today to 60 days ahead |
| `slot_from` | string | yes | `HH:MM`, one of `times` of [schedule/riders](Schedule.md) |
| `slot_to` | string | yes | later than `slot_from`, and not passed when the date is today |
| `rider_id` | string | yes | uuid of an active and available rider. It can be the same one |
| `address` | string | yes | max 250. For this delivery only |
| `postcode` | string | yes | a UK postcode |
| `note` | string | no | max 250, without an NHS number. Empty removes the note |

**Response `200`:** `message` "DR-1001 is rescheduled for 23/12/2026", and `data.failure` with its `id`.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` or `VERSION_CONFLICT`, `422`. A rider who cannot get deliveries and an unknown ID get the same message.

### POST /api/v1/failed-deliveries/{failure}/return

Starts the [return](Returns.md) of the package. The request stays `failed` until staff confirm that the package arrived.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` of the request that was read |

**Response `200`:** `message` "PK-1001 is returning to the pharmacy", and `data.failure` with its `id`.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` or `VERSION_CONFLICT`, `422`.
