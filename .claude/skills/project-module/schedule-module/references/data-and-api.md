# Data and API

Nothing here is built yet. The wireframes give no tables or endpoints. This design follows the Deliveries module.

## Tables

**`delivery_assignments`** (a row is added and later ended, never changed in another way or deleted)

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `delivery_request_id` | uuid | required, FK `delivery_requests.id` |
| `rider_id` | uuid | required, FK `users.id`, always a rider |
| `assigned_at` | timestamp | set by the server |
| `assigned_by` | uuid | required, FK `users.id` |
| `ended_at` | timestamp | empty while it is current. It also stays empty after the delivery: then this is the rider who delivered |
| `end_kind` | varchar(20) | `reassigned`, `rider_cancelled`, `date_changed` |
| `end_reason` | varchar(250) | required for the first two |
| `ended_by` | uuid | FK `users.id`. The rider, when the rider cancelled |
| `current_request_id` | char(36), generated, unique | `delivery_request_id` while `ended_at` is empty, otherwise null |

MySQL has no partial unique index. Do it as `open_order_id` in `2027_01_01_140000_create_delivery_requests_tables.php`:

```php
$table->char('current_request_id', 36)
    ->nullable()
    ->storedAs('case when ended_at is null then delivery_request_id end')
    ->unique();
```

- Index `(rider_id, ended_at)`.
- Check constraint, only on MySQL: `ended_at`, `end_kind` and `ended_by` are all empty or all filled.

**`delivery_requests`**, new columns: `slot_from` and `slot_to`, both `time`, both or neither. They are here and not on the assignment, because the slot stays when a rider cancels (103) and when the rider changes (100).

- Permission `deliveries.assign`, module `deliveries`. Delivery lists uses it too: add it only once.
- Events of the request, in `DeliveryEventType`: `rider_assigned`, `reassigned`, `rider_cancelled`, `unassigned`. `details` has the assignment ID only. Names and reasons stay in the assignment.
- Write new migrations. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`. Changes also have `throttle:schedule-writes`, 60 a minute. Limit the IDs with `whereUuid`.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| GET | `/schedule` | `deliveries.view` | One day: `date`, `page`. Riders with numbers, deliveries, and what riders cancelled |
| GET | `/schedule/riders` | `deliveries.assign` | Riders with availability and numbers for `date`, for 98 and 100 |
| POST | `/schedule/assignments` | `deliveries.assign` | Assign |
| POST | `/schedule/deliveries/{delivery}/reassign` | `deliveries.assign` | Move to another rider, with `version`, `rider_id`, `reason` |
| POST | `/schedule/deliveries/{delivery}/change-date` | `deliveries.edit` | Only for a delivery with a rider, with `version` and `delivery_date`. Ends the assignment |

- There is no endpoint for a status, and none for cancelling in the name of a rider.
- Change date of a delivery without a rider uses `PATCH /deliveries/{id}`, which exists. With a rider it needs the endpoint above, because Deliveries must not use this module.
- Screen 104 uses `GET /deliveries/{id}`, with the last ended assignment added to the answer.
- Validate `date` with `date_format:Y-m-d` and a range, such as a year back and 60 days ahead. Without one, a date such as 9999-12-31 can cause an error 500.

**Assign**

```json
{
  "deliveries": [{ "id": "uuid", "version": 3 }],
  "delivery_date": "2026-12-28",
  "slot_from": "09:00",
  "slot_to": "13:00",
  "rider_id": "uuid"
}
```

Validate `deliveries` as `array`, `list`, `min:1`, `max:50`. `deliveries.*.id` is `uuid` and `distinct`, `deliveries.*.version` an integer from 1. Times are `date_format:H:i`, and then checked against the steps in `config/schedule.php`.

Error codes, all 409: `WRONG_STATUS`, `VERSION_CONFLICT`. They name the request. A rider who cannot be chosen is a 422 on `rider_id`.

## Steps

**Assign**, in one transaction:

1. `RiderLookup::lockAssignable($riderId)` locks the rider and checks active and available
2. If the date changes and a whole list moves with it, lock the list
3. Lock the requests, ordered by ID
4. Check each one: Scheduled, its version, no current assignment, and today's date for a same-day one
5. Save the date, slot and status through `DeliveryService`, add the assignments, write the events

**Reassign**, in one transaction: lock the new rider, lock the request, check Rider assigned and the version, end the current assignment, add the new one, write the event. The status does not change, but raise the version.

**A rider cancels**, in one transaction: lock the request, find the current assignment **of the signed-in rider**, check Rider assigned, end it, set Scheduled, write the event. When the delivery belongs to someone else, answer 404.

**Lock order everywhere:** rider, then order, then delivery list, then delivery requests by ID. Riders and Delivery lists use the same order. Use `DB::transaction(..., attempts: 3)`, because MySQL can stop one of two that wait for each other.

A `UniqueConstraintViolationException` on `current_request_id` becomes the 409. Do not pass the exception on.

## Changes in the Deliveries module

- `DeliveryService` gets one method for each step: `assign`, `reassigned`, `backToScheduled`. Each checks the status before it.
- `edit()` and `cancel()` keep allowing only Scheduled (`lockScheduled`). For SCH-26, this module locks the request, ends the assignment, clears the slot, and calls `DeliveryService` to save the new date, the status Scheduled, and no list.
- The patient and order of a request still never change.
- `DeliveryResource` and `DeliveryListResource` get `rider` (`id`, `rider_code`, `full_name`) and `slot_from` and `slot_to`, read through `AssignmentLookup` for the whole page at once.
- In the website, `riderOf()` in `deliveries/labels.js` always says "Not assigned" now, and `progressOf()` has no rider. Change both.

## `AssignmentLookup`, for other modules

Reads only, and uses no other module's service.

- `currentFor($requestIds)`: the current assignment with its rider, by request ID
- `openCount($riderId)`: requests that are Rider assigned or Out for delivery, on any date. Riders needs it before marking someone inactive
- `countsFor($riderIds, $date)`: number, earliest start and latest end
- `ofRider($riderId, $date)`: for the rider page

## "Rider cancelled"

Worked out: the request is Scheduled, has no current assignment, and its newest assignment ended with `rider_cancelled`. Load the newest assignments for the whole page in one query. Put this rule in one place, and use it for the badge, the box and the order of the list.

## Code to reuse

Checked on 1 January 2027.

| For | Use |
| --- | --- |
| Which dates are allowed | `DeliveryDates::first()` and `last()` |
| UK date, and a UK time on a date | `UkDate::today()`, `UkDate::at($date, $time)` |
| NHS number in the reason | `App\Domains\GpRequests\Rules\NoNhsNumber`, with its own message, as `CancelDeliveryRequest` does |
| Versions | `DeliveryRepository::saveNextVersion()` |
| Pages | `PageMeta`, `ApiResponse` |
| Generated column and check constraints | `2027_01_01_140000_create_delivery_requests_tables.php` |
| Website | `DeliveryStatus.vue`, `ErrorBox`, `FormSelect`, `PageButtons`, `stores/flash.js` |

SQLite ignores row locks. Test the cases "at the same moment" on MySQL too, in a separate database.
