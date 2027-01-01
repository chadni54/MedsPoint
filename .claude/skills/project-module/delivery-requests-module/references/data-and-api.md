# Data and API

Built on 1 January 2027. The sources give no tables or endpoints; the design follows the Orders module. The answers in full are in `docs/modules/Deliveries.md`. Change a table with a new migration.

## Tables

**`delivery_requests`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `request_number` | unsigned integer | unique. Lists sort by it |
| `request_code` | varchar(20) | unique, made by the server, such as DR-1001 |
| `patient_id` | uuid | required, FK `patients.id`. Always the main record when created |
| `order_id` | uuid | required, FK `orders.id`. Not unique |
| `patient_address_id` | uuid | optional, FK `patient_addresses.id`. The saved address with the same text. Empty when staff typed another |
| `address`, `postcode` | varchar(250), varchar(8) | required |
| `delivery_type` | varchar(20) | `normal`, `same_day` |
| `delivery_date` | date | required |
| `neighbour_name`, `neighbour_door` | varchar(120), varchar(20) | both or neither |
| `note` | varchar(250) | optional |
| `status` | varchar(30) | default `scheduled` |
| `status_changed_at` | timestamp | for "since 10:42" and "Last updated" |
| `cancel_reason` | varchar(250) | required when cancelled, otherwise empty |
| `version` | unsigned integer | goes up by 1 on each save |
| `created_by` | uuid | required, FK `users.id` |
| `created_at`, `updated_at` | timestamp | |
| `open_order_id` | char(36), generated, unique | `order_id` while the status is open, otherwise null |

Do not add rider, package or proof columns. Their modules add them.

**`delivery_request_events`** (only added to): `id` bigint, `delivery_request_id` FK, `event` varchar(40), `details` JSON, `done_by` FK `users.id` (empty when the system did it), `created_at`.

Events now: `created`, `edited`, `cancelled`. For `edited`, save the names of the changed fields, with old and new values only for the date and type. Names, addresses and notes stay out of `details`.

## Database rules

- MySQL has no partial unique index. Do it as `primary_for_patient_id` in `patient_addresses` does:

```php
$table->char('open_order_id', 36)
    ->nullable()
    ->storedAs("case when status in ('scheduled', 'rider_assigned', 'out_for_delivery') then order_id end")
    ->unique();
```

- The open statuses are then written in the migration and in the enum (`DeliveryStatus::isOpen()`). A test compares the two: change both together.
- Check constraints, only on MySQL, as in `2026_12_31_130100_create_orders_tables.php`: the neighbour's two fields together, and `cancel_reason` exactly when cancelled.
- Index: `(status, delivery_date)`, besides the unique and foreign keys.
- `number_sequences`: name `delivery_requests`, `last_number` 1000. The first request is DR-1001 (C7).
- The same migration adds the permissions, and `down()` removes them.
- **Never run `migrate:fresh`.** The local MySQL server is shared with other projects.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`. Changes also have `throttle:delivery-writes`.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/deliveries/search` | `deliveries.view` | List and tab counts, newest first: `tab`, `search`, `status`, `type`, `period` (`today`, `tomorrow`, `week`, `passed`), `only_open`, `patient_id`, `order_id`, `page` |
| GET | `/deliveries/{id}` | `deliveries.view` | Details with history |
| GET | `/deliveries/form/{patient}` | `deliveries.edit` | For the form: patient with NHS number, addresses, note, orders that can be chosen with their package, open requests |
| POST | `/deliveries` | `deliveries.edit` | Create |
| PATCH | `/deliveries/{id}` | `deliveries.edit` | Edit, with `version` and every field |
| POST | `/deliveries/{id}/cancel` | `deliveries.edit` | Cancel, with `version` and `reason` |

- There is no endpoint for a status, and none to delete.
- The form endpoint works out the proposed date for Normal, so that the days are only in `config/deliveries.php`.
- Limit `{id}` with `whereUuid`.

**Create**

```json
{
  "patient_id": "uuid",
  "order_id": "uuid",
  "address": "1 Test Street, Manchester",
  "postcode": "M1 1AE",
  "delivery_type": "normal",
  "delivery_date": "2026-12-28",
  "neighbour_name": null,
  "neighbour_door": null,
  "note": "Ring the side door"
}
```

**Which statuses each action accepts**

| Action | Request | Order |
| --- | --- | --- |
| Create | none open for the order | `packed`, `failed` |
| Edit, cancel | `scheduled` | any, not checked |

An order becomes `failed` only through a failed request, which is closed, so a new one can follow. See B5.

Error codes, all 409: `PATIENT_INACTIVE` (from Patients), `WRONG_STATUS`, `VERSION_CONFLICT`. Everything else is 422 with `errors`, so that the form shows all problems at once. An order that is not packed, or that has an open request, is an error on `order_id`.

## Create, step by step

In one transaction:

1. `PatientService::forNewWork()` gives the main record.
2. Lock the order and check that its patient is one of `recordIds()`. If not, answer as for an order that does not exist.
3. Check the order's status.
4. Check that the order has a package, and look for a saved address of the main record with the same text.
5. Set the date for a same-day delivery.
6. `NumberSequence::next('delivery_requests')`, save, and write the event.

A `UniqueConstraintViolationException` on `open_order_id` becomes the error on `order_id` with the other request's code. Do not pass the exception on: its message holds the values, such as the address.

## Code it uses

Checked on 1 January 2027.

| For | Use |
| --- | --- |
| Patient to save on | `PatientService::forNewWork()`, `Patient::recordIds()` |
| Orders of a patient | `OrderLookup::find()`, `readyForDelivery()`, `existsForPatients()` |
| Codes | `NumberSequence` |
| UK date | `App\Shared\Support\UkDate` |
| Search text | `App\Shared\Support\LikeSearch` |
| Pages | `App\Shared\Support\PageMeta`, `ApiResponse` |
| NHS number in the note | `App\Domains\GpRequests\Rules\NoNhsNumber`, which takes its own message. Used from there for now; `App\Shared\Rules` would be a better place |
| Versions and wrong statuses | the pattern of `OrderAccess` |
| Write limit | `RateLimiter::for('delivery-writes')` in `AppServiceProvider` |
| Choosing a patient | `PatientPicker.vue` in `frontend/src/modules/orders/components/` |
| List state | the pattern of `orders/stores/orderList.js` |

`PatientPicker` shows NHS numbers from the patient search, masked by permission. That answer comes from Patients, and the list here still has none.

SQLite ignores row locks. Test two requests for one order at the same moment on MySQL too, in a separate database.
