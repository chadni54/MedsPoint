# Riders

A rider is a user who delivers and signs in to the rider app with a rider ID and a PIN. Staff manage riders here. **The rider app and its sign in are not built yet**, so a PIN cannot be used so far. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/riders.php`.

## Rules for every endpoint here

- **Riders only:** the ID of a staff user gives `404`.
- **PIN:** only the answers of add, activate, edit and reset-pin can have `temporary_pin`, once, with `Cache-Control: no-store, private`. It is text, because it can start with 0. Show it, and do not save it.
- **Rider ID:** the server gives it. It never changes.
- **Availability** is one switch for every date. Only the rider changes it, in the app.
- **Riders are never deleted.** Each change is kept in `auth_events` with its time and person.
- **Limits:** 120 requests per minute for each person. Changes are also limited to 60 per minute together, and PIN resets to 10.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

"Rider" below means:

```json
{
  "id": "019b7400-0000-7000-8000-000000000090",
  "rider_code": "RD-1001",
  "full_name": "Sam Carter",
  "rider_type": "in_house",
  "phone": "+447700900123",
  "status": "active",
  "pin_status": "set",
  "is_available": true,
  "availability_changed_at": null,
  "version": 1,
  "created_at": "2026-12-22T11:15:00+00:00"
}
```

- `rider_type` is `in_house` or `freelance`, and `status` is `active` or `inactive`.
- `pin_status` is `set` (chosen by the rider), `temporary` (given by staff) or `locked`.

"Saved rider" is `data.rider` with the rider, and `data.temporary_pin` with the PIN or `null`.

## Riders

### POST /api/v1/riders/search

Lists riders, 25 on a page, lowest rider ID first. It is a `POST` so that a typed name or number is not in the web address or the server's access log.

**Access:** staff session with `riders.manage`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `tab` | string | no | `active` or `inactive`. All without it |
| `search` | string | no | max 120. Part of the name, rider ID or contact number |
| `type` | string | no | `in_house` or `freelance` |
| `page` | integer | no | from 1 |

**Response `200`:** `data.riders` with riders, each also with `deliveries_today`, `data.counts` with `all`, `active` and `inactive`, and `data.meta`. `counts` follows `type`, but not `tab` or `search`.

**Errors:** `401`, `403`, `422`.

### POST /api/v1/riders

Adds a rider with a temporary PIN. An inactive rider gets no PIN until somebody makes them active.

**Access:** staff session with `riders.manage`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `full_name` | string | yes | max 120 |
| `phone` | string | yes | a UK mobile number. Saved as `+447700900123` |
| `rider_type` | string | yes | `in_house` or `freelance` |
| `status` | string | yes | `active` or `inactive` |

**Response `201`:** `message` "Adam Price is added as a freelance rider", and the saved rider.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/riders/{rider}

Returns one rider, also with `open_deliveries`: the number of unfinished deliveries on any date.

**Access:** staff session with `riders.manage`. **Rate limit:** 120 per minute.

**Response `200`:** the rider in `data.rider`.

**Errors:** `401`, `403`, `404`.

### GET /api/v1/riders/{rider}/deliveries

Lists the deliveries of a rider, 25 on a page.

**Access:** staff session with `riders.manage` and `deliveries.view`. **Rate limit:** 120 per minute.

| Query | Type | Required | Rules |
| --- | --- | --- | --- |
| `date` | string | no | `YYYY-MM-DD`. Today without it |
| `only_open` | boolean | no | `1` for the unfinished deliveries of every date. `date` is ignored then |
| `page` | integer | no | from 1 |

**Response `200`:** `data.date` (`null` with `only_open`), `data.deliveries` with the rows of [deliveries/search](Deliveries.md), and `data.meta`.

**Errors:** `401`, `403`, `404`, `422`.

### PATCH /api/v1/riders/{rider}

Edits a rider. Send every field. Another `status` has the same rules as deactivate and activate below.

**Access:** staff session with `riders.manage`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `full_name`, `phone`, `rider_type`, `status` | string | yes | as for a new rider |

**Response `200`:** `message` "Sam Carter is saved", and the saved rider.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT` or `OPEN_DELIVERIES`, `422`.

### POST /api/v1/riders/{rider}/deactivate

Makes a rider inactive and ends their sessions. Refused while the rider has unfinished deliveries on any date, or a package of a failed delivery that is not rescheduled or back.

**Access:** staff session with `riders.manage`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |

**Response `200`:** `message` "Sam Carter is inactive", and the saved rider.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT` or `OPEN_DELIVERIES`, `422`.

### POST /api/v1/riders/{rider}/activate

Makes a rider active again, with a new temporary PIN. Nothing changes, and there is no PIN, when the rider is active already.

**Access:** staff session with `riders.manage`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |

**Response `200`:** `message` "Sam Carter is active", and the saved rider.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT`, `422`.

### POST /api/v1/riders/{rider}/reset-pin

Gives an active rider a new temporary PIN, removes the lock and ends their sessions. It has no fields.

**Access:** staff session with `riders.reset_pin`. **Rate limit:** 10 per minute.

**Response `200`:** `message` "Sam Carter has a new temporary PIN", and the saved rider.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` for an inactive rider.
