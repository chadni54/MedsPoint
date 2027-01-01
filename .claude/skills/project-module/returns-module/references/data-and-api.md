# Data and API

This was the design. It was built on 1 January 2027, and the exact fields are in `docs/modules/Returns.md`. Different from the design: the answer has no version of the request, because the form to reschedule reads the attempt itself.

## Table `delivery_returns`

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `delivery_failure_id` | uuid | required, **unique**, FK `delivery_failures.id`. Gives the request, rider, package and reason |
| `started_at` | timestamp | set by the server |
| `started_by` | uuid | required, FK `users.id` |
| `brought_back_at` | timestamp | empty until the rider records it |
| `rider_comment` | varchar(250) | optional, from the app |
| `confirmed_at` | timestamp | empty while it waits |
| `confirmed_by` | uuid | FK `users.id`, always staff |
| `staff_comment` | varchar(250) | optional, only with a confirmation |

- No package, patient or rider column: read them through the attempt. Copies could disagree.
- Index `(confirmed_at, started_at)`.
- Check constraints, only on MySQL: `confirmed_at` and `confirmed_by` together, no `staff_comment` without them, no `rider_comment` without `brought_back_at`.
- The model refuses deleting, as `DeliveryAssignment` does.
- Write a new migration, after the one of `delivery_failures`. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

New values in `DeliveryEventType`: `brought_back`, `returned`. `return_started` comes from Failed deliveries. `details` has IDs only. `DeliveryStatus::Returned` exists already.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`. Limit the IDs with `whereUuid`.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/returns/search` | `deliveries.view` | List and tab counts: `tab`, `search`, `rider_id`, `days`, `page` |
| GET | `/returns/{return}` | `deliveries.view` | One return |
| POST | `/returns/{return}/confirm` | `deliveries.edit`, `throttle:return-writes` (60 a minute, in `AppServiceProvider`) | Confirm |

```json
{ "is_checked": true, "comment": null }
```

- `is_checked` uses the rule `accepted`. Nothing else is needed: a return has no version, because it can only be confirmed once.
- `days` filters on `confirmed_at` and never hides what waits. Left out means 30, null means every date.
- There is no endpoint to start a return here: it is `POST /failed-deliveries/{failure}/return`. There is none to cancel one.
- The answer for one return has the ID of the attempt, for "Reschedule delivery", and the version of the request.
- `return` is a reserved word in PHP. Name the class `DeliveryReturn` and the controller argument `$id`.

Error code, 409: `WRONG_STATUS`.

## Steps

**Lock order everywhere:** rider, then order, then delivery list, then delivery requests by ID, then the attempt and its return. Use `DB::transaction(..., attempts: 3)`.

**Start** (`ReturnService::start($failure, $user)`): called inside the transaction of Failed deliveries, which has the locks and has checked the status. It only adds the row. A `UniqueConstraintViolationException` becomes the 409.

**Confirm**, in one transaction:

1. Read the return to find its request and order, without using its state
2. Lock the order, the request, then the return
3. Check that it is not confirmed, and that the request is Failed
4. Fill `confirmed_at`, `confirmed_by` and the comment
5. `DeliveryService::returned()` sets the request to Returned, raises its version and writes the event

**The rider brings it back**, for the rider app: find the return among those of the signed-in rider, lock as above, check that it is not confirmed and not recorded yet, fill the time and comment, write the event. The time comes from the server.

## Changes in other modules

Checked on 1 January 2027.

| Where | Now | Change |
| --- | --- | --- |
| `DeliveryService` | nothing sets `returned` | `broughtBack()` and `returned()`. Each checks that the request is Failed |
| `PackageStatus` | worked out from the order. Failed is in the tab Out for delivery | The package page shows "Returned to pharmacy" and a link, from the newest request. The tab stays (open point B2) |
| `RiderService` | counts only open requests | A return that waits keeps the rider active (FAIL-39) |
| `navigation.js` | | "Returns" below Failed deliveries |

## Code to reuse

| For | Use |
| --- | --- |
| Tabs, counts, filters | `DeliveryRepository`, `ListTabs.vue`, `PageButtons.vue`, `stores/deliveryList.js` |
| "Last 30 days" that keeps open work | `PackageRepository::filtered()` |
| Search | `LikeSearch`, `PatientNameSearch` |
| NHS number in a comment | `NoNhsNumber`, with its own message |
| Rider's name in an answer | `RiderSummaryResource` |
| Messages and errors on the page | `stores/flash.js`, `ErrorBox.vue`, `FieldError.vue`, `useFormSubmit` |

SQLite ignores row locks. Test two confirmations at the same moment on MySQL too, in a separate database.
