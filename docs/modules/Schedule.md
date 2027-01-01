# Schedule

Shows riders and deliveries for one day, and gives deliveries to riders. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/schedule.php`.

## Rules for every endpoint here

- **Assigning moves a request** from `scheduled` to `rider_assigned`. The order stays `packed`.
- **Date:** the deliveries keep their own date. To move one, change its date first.
- **Time slot:** times in the UK, every 30 minutes from 08:00 to 20:00.
- **Every rider is kept:** each assignment has its person, time, end and reason. None is deleted.
- **A rider cancels only in the rider app**, which is not built yet. There is no endpoint for staff to do it.
- **No medicines, NHS numbers or contact numbers** in any answer.
- **Limits:** 120 requests per minute for each person. Changes are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

"Saved delivery" has `id`, `request_code`, `status` and the new `version`. "Rider of the day" means:

```json
{
  "id": "019b7400-0000-7000-8000-000000000090",
  "rider_code": "RD-1001",
  "full_name": "Sam Carter",
  "rider_type": "in_house",
  "status": "active",
  "is_available": true,
  "is_pin_locked": false,
  "deliveries": { "count": 6, "from": "09:00", "to": "18:00" }
}
```

- `deliveries` has the number for that day, also finished ones, with the earliest start and the latest end.
- `is_available` is what the rider says now. It is not for a date.
- Inactive riders are only there on a day when they have deliveries.

## Schedule

### GET /api/v1/schedule

Returns one day.

**Access:** staff session with `deliveries.view`. **Rate limit:** 120 per minute.

| Query | Type | Required | Rules |
| --- | --- | --- | --- |
| `date` | string | no | `YYYY-MM-DD`, from 366 days back to 60 days ahead. Today without it |
| `page` | integer | no | from 1. For the deliveries |

**Response `200`:** `data.date`, `data.riders` with riders of the day, `data.deliveries` with rows of [deliveries/search](Deliveries.md), 25 on a page, `data.cancelled_by_riders` and `data.meta`.

- `deliveries` has no cancelled requests. The ones that a rider cancelled come first, then the others without a rider, then by time.
- `cancelled_by_riders` has the same rows for every delivery that needs a new rider after its rider cancelled, **on any date**.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/schedule/riders

Returns what the forms to assign and reassign need.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 120 per minute.

| Query | Type | Required | Rules |
| --- | --- | --- | --- |
| `date` | string | no | as above |

**Response `200`:** `data.date`, `data.riders` with riders of the day, and `data.times` with the times to choose from.

**Errors:** `401`, `403`, `422`.

### POST /api/v1/schedule/assignments

Gives one or more deliveries to a rider. If one cannot be assigned, none is.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `deliveries` | array | yes | 1 to 50 objects with `id` and `version`. All `scheduled`, with the same date, today or later |
| `slot_from` | string | yes | `HH:MM`, one of `times` |
| `slot_to` | string | yes | later than `slot_from`, and not passed when the date is today |
| `rider_id` | string | yes | uuid of an active and available rider |

**Response `201`:** `message` "3 deliveries are assigned to Sam Carter", and the saved deliveries in `data.deliveries`.

**Errors:** `401`, `403`, `409` `WRONG_STATUS` or `VERSION_CONFLICT` with the request ID in the message, `422`.

### POST /api/v1/schedule/deliveries/{delivery}/reassign

Gives a `rider_assigned` delivery to another rider. The date and time slot stay.

**Access:** staff session with `deliveries.assign`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `rider_id` | string | yes | uuid of another active and available rider |
| `reason` | string | yes | max 250, without an NHS number |

**Response `200`:** `message` "DR-1001 is moved to Sam Carter", and the saved delivery in `data.delivery`.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` or `VERSION_CONFLICT`, `422`.

### POST /api/v1/schedule/deliveries/{delivery}/change-date

Moves a `rider_assigned` delivery to another date. It loses its rider, time slot and delivery list, and is `scheduled` again. Without a rider, edit the request.

**Access:** staff session with `deliveries.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `delivery_date` | string | yes | another date, from today to 60 days ahead. Not for a same-day delivery, unless it failed before |

**Response `200`:** `message` "DR-1001 has a new date. Assign a rider again", and the saved delivery in `data.delivery`.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS` or `VERSION_CONFLICT`, `422`.
