# Returns

Packages that riders bring back after a [failed delivery](FailedDeliveries.md). Staff confirm each one. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/returns.php`.

## Rules for every endpoint here

- **Start a return** with `POST /api/v1/failed-deliveries/{failure}/return`. It cannot be cancelled: confirm it, and then reschedule the delivery.
- **Only staff confirm.** A rider records "brought back" in the rider app, which is not built yet. Staff can confirm without it.
- **After the confirmation** the request is `returned`. The order stays `failed` until the delivery is rescheduled.
- **Stock does not change.** Medicine never goes back to stock automatically.
- **No medicines, addresses, contact numbers or NHS numbers** in any answer.
- **Limits:** 120 requests per minute for each person. Changes are also limited to 60 per minute.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

| Status | Meaning |
| --- | --- |
| `waiting` | The package is not confirmed yet |
| `returned` | Staff have it |

## Returns

### POST /api/v1/returns/search

Returns one page of returns, 25 on a page. Waiting ones come first, the longest wait on top. It is a `POST` so that names stay out of web addresses.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `tab` | string | no | `waiting` or `returned`. All without it |
| `search` | string | no | max 120. Part of a package ID, patient name or ID, or rider name |
| `rider_id` | string | no | uuid |
| `days` | integer | no | 7, 30, 90 or 365, for the day of the confirmation. 30 without it, every date with `null`. It never hides waiting ones |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "Success",
  "data": {
    "returns": [
      {
        "id": "019b7400-0000-7000-8000-0000000000b0",
        "status": "waiting",
        "package": { "id": "019b7400-0000-7000-8000-000000000080", "package_code": "PK-1001" },
        "delivery": { "id": "019b7400-0000-7000-8000-000000000070", "request_code": "DR-1001" },
        "patient": { "id": "019b7400-0000-7000-8000-000000000010", "patient_code": "PT-1001", "full_name": "Ann Example" },
        "rider": { "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house" },
        "rider_comment": null,
        "reason": "no_one_home",
        "started_at": "2026-12-22T11:00:00+00:00",
        "brought_back_at": null,
        "confirmed_at": null
      }
    ],
    "counts": { "all": 4, "waiting": 2, "returned": 2 },
    "riders": [{ "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house" }],
    "meta": { "page": 1, "per_page": 25, "total": 4, "last_page": 1 }
  }
}
```

- `counts` follows the filters, but not `tab` or `search`.
- `brought_back_at` is `null` while the rider has not recorded it.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/returns/{return}

Returns one return.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

**Response `200`:** `data.return` has the fields of the list, and also:

- `delivery` with `status` and `delivery_type`, and `order` with `id` and `order_code`
- `failure`: `id`, `attempted_at`, `comment` and `is_rescheduled`
- `started_by`, `confirmed_by` and `staff_comment`

**Errors:** `401`, `403`, `404`.

### POST /api/v1/returns/{return}/confirm

Confirms that the package is at the pharmacy. The server saves the person and time.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `is_checked` | boolean | yes | must be `true`: the package ID was checked |
| `comment` | string | no | max 250, without an NHS number |

**Response `200`:** `message` "PK-1001 is back at the pharmacy", and `data.return` as above.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` when it is confirmed already, with the name of that person, `422`.
