# Delivery lists

A delivery list groups delivery requests of one type and date, so that staff can plan them together. A delivery can also get a rider without a list, in [Schedule](Schedule.md). See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/delivery_lists.php`.

## Rules for every endpoint here

- **Status, riders and time slots** are worked out from the deliveries. No endpoint accepts them.
- **A request leaves its list** when it is cancelled or its type or date changes. When the last one has left, the list is closed: it is not in the search any more, but its ID still works.
- **Lists are never deleted.** Creating, adding and removing are kept with their time and person.
- **No medicines and no NHS numbers** in any answer.
- **Limits:** 120 requests per minute for each person. Changes are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

| Status | When. The first line that fits counts |
| --- | --- |
| `out_for_delivery` | At least one delivery is out for delivery |
| `scheduled` | At least one delivery needs a rider |
| `rider_assigned` | At least one delivery has a rider and is not picked up |
| `delivered` | All are finished, also when some failed. See `failed_count` |
| `null` | The list is closed |

"List" below means:

```json
{
  "id": "019b7400-0000-7000-8000-0000000000a0",
  "list_code": "DL-101",
  "delivery_type": "normal",
  "delivery_date": "2026-12-28",
  "status": "rider_assigned",
  "delivery_count": 3,
  "failed_count": 0,
  "slots": [{ "from": "09:00", "to": "13:00" }],
  "riders": [
    { "id": "019b7400-0000-7000-8000-000000000090", "rider_code": "RD-1001", "full_name": "Sam Carter", "rider_type": "in_house", "delivery_count": 3 }
  ],
  "created_at": "2026-12-22T11:15:00+00:00"
}
```

"Listed delivery" is a row of [deliveries/search](Deliveries.md), also with `address`, `postcode` and `package_code`.

## Delivery lists

### POST /api/v1/delivery-lists/search

Lists delivery lists, 25 on a page, the newest first. It is a `POST` so that a typed name is not in the web address or the server's access log.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `tab` | string | no | `normal` or `same_day`. All without it |
| `search` | string | no | max 120. Part of the list ID, a request ID or the name of a rider |
| `date` | string | no | `YYYY-MM-DD` |
| `rider_id` | string | no | uuid |
| `status` | string | no | one of the four statuses |
| `page` | integer | no | from 1 |

**Response `200`:** `data.lists`, `data.counts` with `all`, `normal` and `same_day`, `data.riders` with every rider who is in a list, for the filter, and `data.meta`. `counts` follows the other filters, but not `tab` or `search`.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/delivery-lists/choices

Returns the requests that can be added to a list: `scheduled`, with a package, and without a list.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 120 per minute.

| Query | Type | Required | Rules |
| --- | --- | --- | --- |
| `type` | string | yes | `normal` or `same_day` |
| `date` | string | for `normal` | `YYYY-MM-DD`. Today without it for `same_day` |

**Response `200`:** `data.date`, `data.deliveries` with at most 200 listed deliveries, and `data.has_more`.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/delivery-lists/{list}

Returns one list with its deliveries.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

**Response `200`:** the list in `data.list`, also with `created_by`, `assigned_at` and `assigned_by` of the newest assignment (or `null`), and `deliveries` with the listed deliveries.

**Errors:** `401`, `403`, `404`.

### POST /api/v1/delivery-lists

Creates a list. If one request cannot be added, nothing is saved.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `delivery_type` | string | yes | `normal` or `same_day` |
| `delivery_date` | string | for `normal` | from today to 60 days ahead. For `same_day` the server always uses today |
| `delivery_ids` | array | yes | 1 to 50 different uuids of requests that can be added, of this type and date |

**Response `201`:** `message` "Delivery list DL-101 created", and `id` and `list_code` in `data.list`.

**Errors:** `401`, `403`, `422`. On `delivery_ids` it names the requests that are not free any more.

### POST /api/v1/delivery-lists/{list}/deliveries

Adds requests to a list. A list can have 50.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `delivery_ids` | array | yes | as for a new list |

**Response `200`:** `message` "2 deliveries added to DL-101", and `id` and `list_code` in `data.list`.

**Errors:** `401`, `403`, `404`, `422`.

### DELETE /api/v1/delivery-lists/{list}/deliveries/{delivery}

Takes a request without a rider out of the list. The request itself stays `scheduled`.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 60 per minute.

**Response `200`:** `message` "DR-1001 removed from DL-101".

**Errors:** `401`, `403`, `404` also when the request is not in this list, `409` `WRONG_STATUS` or `LAST_DELIVERY`.
