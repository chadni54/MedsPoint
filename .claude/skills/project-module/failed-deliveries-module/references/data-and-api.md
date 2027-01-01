# Data and API

This was the design. It was built on 1 January 2027, and the exact fields are in `docs/modules/FailedDeliveries.md`. Different from the design: the attempt also keeps the `address` and `postcode`, rescheduling also takes `address`, `postcode` and `note` (B6), and the time of pickup is `status_changed_at` of the request.

## Table `delivery_failures`

One row for each failed attempt.

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `delivery_request_id` | uuid | required, FK `delivery_requests.id` |
| `assignment_id` | uuid | required, **unique**, FK `delivery_assignments.id`. Gives the rider, and allows one failure for each attempt |
| `delivery_date` | date | copy from the request. Rescheduling changes the request |
| `slot_from`, `slot_to` | time | copies, both or neither |
| `reason` | varchar(30) | see B3 |
| `comment` | varchar(250) | optional |
| `attempted_at` | timestamp | UTC |
| `recorded_by` | uuid | required, FK `users.id`. The rider, or staff |
| `created_at` | timestamp | when it was recorded |
| `rescheduled_at` | timestamp | empty until staff reschedule |
| `rescheduled_by` | uuid | FK `users.id`, filled together with `rescheduled_at` |
| `new_assignment_id` | uuid | FK `delivery_assignments.id`, filled together with `rescheduled_at` |

- Index `(attempted_at)` and `(delivery_request_id, attempted_at)`.
- Check constraints, only on MySQL: the two slots together, the three `rescheduled` columns together.
- No status column. The badge comes from `rescheduled_at` and from `delivery_returns`.
- The model refuses deleting, as `DeliveryAssignment` does.
- Write a new migration. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

## New values in existing enums

| Enum | New | Note |
| --- | --- | --- |
| `DeliveryEventType` | `failed`, `rescheduled`, `return_started` | `details`: IDs, and for `rescheduled` the old and new date. Never the comment |
| `OrderEventType` | `delivery_failed`, `delivery_rescheduled` | with the DR number |
| `AssignmentEnd` | `rescheduled` | without an `end_reason`: the reason is in the failure |

Each has labels in `frontend/src/modules/*/labels.js`. `DeliveryStatus` and `open_order_id` do not change.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`. Changes also have a limiter `failed-delivery-writes`, 60 a minute, in `AppServiceProvider`. Limit the IDs with `whereUuid`.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/failed-deliveries/search` | `deliveries.view` | List and tab counts: `tab`, `search`, `rider_id`, `reason`, `days`, `page` |
| GET | `/failed-deliveries/{failure}` | `deliveries.view` | One attempt |
| GET | `/failed-deliveries/form` | `deliveries.edit` | Requests that are out, with patient name, rider and pickup time, and the reasons |
| POST | `/failed-deliveries` | `deliveries.edit` | Record |
| POST | `/failed-deliveries/{failure}/reschedule` | `deliveries.assign` | Reschedule |
| POST | `/failed-deliveries/{failure}/return` | `deliveries.edit` | Start the return, with `version` |

- `days` works as in `SearchOrdersRequest`: left out means 30, null means every date.
- The riders and times of the form come from `GET /schedule/riders?date=`, which exists.
- The contact number is only in the answer for one attempt, not in the list.

```json
{ "delivery_id": "uuid", "version": 4, "reason": "no_one_home",
  "attempt_date": "2026-12-22", "attempt_time": "10:20", "comment": "Rang the side door twice, no answer" }
```

```json
{ "version": 5, "delivery_date": "2026-12-23", "slot_from": "14:00", "slot_to": "18:00", "rider_id": "uuid" }
```

`version` is always the one of the delivery request. Error codes, all 409: `WRONG_STATUS`, `VERSION_CONFLICT`. Wrong fields are 422 with `errors`, all at once.

## Steps

**Lock order everywhere:** rider, then order, then delivery list, then delivery requests by ID, then the attempt and its return. Use `DB::transaction(..., attempts: 3)`.

The order ID comes from the request. Read it without a lock first, lock the order, then lock the request. The order of a request never changes, so this is safe.

**Record**, in one transaction:

1. Lock the order, then the request. Check Out for delivery and the version
2. Lock the current assignment. Check the time against the event `out_for_delivery`
3. Save the attempt with the copies of date and slot
4. Move the request to Failed and the order to Failed, and write both events
5. Do **not** end the assignment

A `UniqueConstraintViolationException` on `assignment_id` becomes the 409. Do not pass it on: its message has the values.

The rider app calls the same method. It looks the delivery up among the rider's own first, and answers 404 for any other, as `ScheduleService::cancelByRider()` does.

**Reschedule**, in one transaction:

1. `RiderLookup::lockAssignable()`, then the order, then the request
2. Check that this is the newest attempt of the request, that it is not rescheduled, and that the request is Failed without a return, or Returned
3. Check the date and that the slot has not ended
4. End the current assignment with `rescheduled`, and start the new one
5. Save the date, slot, status Rider assigned and no list on the request. Move the order to Packed. Write both events
6. Fill the three `rescheduled` columns

**Start a return**, in one transaction: lock the order and request, check Needs review and the version, call `ReturnService::start()`, raise the version of the request and write the event. The status stays Failed.

## Changes in other modules

Checked on 1 January 2027.

| Where | Now | Change |
| --- | --- | --- |
| `DeliveryService` | no step after Rider assigned | `failed()`, `rescheduled()`, `returnStarted()`. Each checks the status before it |
| Orders | only `PackingService` moves an order from outside | A service for Deliveries with `failed()` and `packedAgain()`, which locks, checks and writes the event |
| `ScheduleService` | the only one that starts and ends assignments | A method to end the old and start the new one. `AssignmentRepository` stays private to Schedule |
| `OrderStatus::isReadyForDelivery()` | `packed` and `failed` | Only `packed` (FAIL-40). Also in `OrderDelivery.vue`, which has its own list, and in the tests of DEL-10 |
| `DeliveryService::edit()` | sets today for every same-day request | A rescheduled same-day request that a rider cancels is Scheduled again with a later date. Editing its note must not move it to today |
| `ScheduleService::changeDate()` | refuses every same-day delivery | The same case: allow it after a failure, or staff cannot move it |
| `RiderService::refuseWithOpenDeliveries()` | counts open requests only | Also packages of failed requests that are not back (FAIL-39) |
| `AssignmentLookup::countsFor()` | joins the current assignment with the date of the request | Nothing. A failed delivery counts on its day until it is rescheduled |
| `navigation.js` | Delivery group ends with Schedule | "Failed deliveries" below Schedule |
| `docs/architecture.md` | lock order up to the requests | Add the attempt and the return |

## Code to reuse

| For | Use |
| --- | --- |
| Tabs, counts, filters | `DeliveryRepository::page()` and `countByStatus()`, `ListTabs.vue`, `PageButtons.vue`, `stores/deliveryList.js` |
| "Last 30 days" that keeps open work | `PackageRepository::filtered()` |
| Search | `LikeSearch`, `PatientNameSearch` |
| Dates, slots | `UkDate::at()`, `DeliveryDates`, `TimeSlots::times()` |
| NHS number in a comment | `NoNhsNumber`, with its own message |
| Rider's name in an answer | `RiderSummaryResource`, without the contact number |
| Table of riders | `AssignPage.vue` in `frontend/src/modules/schedule/pages/`. Make the table a component and use it in both |
| Question before a return | `ConfirmDialog.vue` |

SQLite ignores row locks. Test the cases "at the same moment" on MySQL too, in a separate database.
