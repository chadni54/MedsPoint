# Data and API

Built on 1 January 2027. This is the design from before: where it differs, the code and `docs/modules/` are right. `rider_profiles` and two endpoints come from `auth-module`. The rest was designed for this skill and follows the Orders and Deliveries modules.

## Tables

A rider's name, number and status are in `users`: `user_type` is `delivery_rider`, `full_name`, `phone` (required here), `status` (`active` or `inactive`, never `invited`), `failed_login_count` for wrong PINs, `created_by`. `email` and `password` stay empty.

**`rider_profiles`**

| Column | Type | Rule |
| --- | --- | --- |
| `user_id` | uuid | PK, FK `users.id` |
| `rider_number` | unsigned integer | unique. Lists sort by it (N) |
| `rider_code` | varchar(20) | unique, made by the server, such as RD-1001 |
| `rider_type` | varchar(20) | `in_house`, `freelance` |
| `pin_hash` | varchar(255) | required. In `$hidden` |
| `must_change_pin` | boolean | default true |
| `pin_locked_at` | timestamp | empty unless locked |
| `is_available` | boolean | default true (N, open point B1) |
| `availability_changed_at` | timestamp | empty until the rider changes it (N) |
| `version` | unsigned integer | goes up by 1 on each save by staff (N) |
| `created_at`, `updated_at` | timestamp | |

- `number_sequences`: name `riders`, `last_number` 1000. The first rider is RD-1001.
- Index `rider_type`. `users` already has indexes on `user_type` and `status`.
- The permissions already exist. Do not add them again.
- Write a new migration. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

**Events** go in `auth_events`, with the codes of `auth-module`: `user_created`, `user_updated`, `pin_reset`, `user_deactivated`, `user_activated`. Add the missing ones to `AuthEventType`. For `user_updated`, `details` has old and new values, as for staff. Never a PIN.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`. Changes also have `throttle:rider-writes`. Limit `{rider}` with `whereUuid`.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/riders/search` | `riders.manage` | List and tab counts: `tab` (`active`, `inactive`), `search`, `type`, `page` |
| POST | `/riders` | `riders.manage` | Add. Returns the temporary PIN once |
| GET | `/riders/{rider}` | `riders.manage` | Details, with the number of open deliveries |
| GET | `/riders/{rider}/deliveries` | `riders.manage` and `deliveries.view` | Deliveries of a day (`date`, default today), or all open ones (`only_open`), with `page` |
| PATCH | `/riders/{rider}` | `riders.manage` | Edit, with `version` and every field, also the status |
| POST | `/riders/{rider}/deactivate` | `riders.manage` | Mark inactive, with `version` |
| POST | `/riders/{rider}/activate` | `riders.manage` | Mark active, with `version`. Returns a temporary PIN once |
| POST | `/riders/{rider}/reset-pin` | `riders.reset_pin` | Returns a temporary PIN once |

- There is no endpoint to delete a rider, to set a chosen PIN, or for staff to change availability.
- A `PATCH` from inactive to active returns the PIN too, because it does the same as `/activate`.
- `rider-writes`: 60 a minute, as the others. `reset-pin` gets its own, lower limit, such as 10 a minute (N).

**Answer with a PIN**, for add, activate and reset. Header `Cache-Control: no-store, private`.

```json
{
  "rider": { "id": "uuid", "rider_code": "RD-1006", "full_name": "Adam Price", "version": 1 },
  "temporary_pin": "048213"
}
```

No other answer has the key `temporary_pin`. Do not put it in `RiderResource`, where it could appear by accident.

Error codes, all 409: `OPEN_DELIVERIES` (with `errors.open_deliveries`, the number), `WRONG_STATUS`, `VERSION_CONFLICT`. Everything else is 422.

## Steps

**Add**, in one transaction: `NumberSequence::next('riders')`, save the `users` row, save `rider_profiles` with the hashed PIN, record `user_created`. Hash the PIN before the transaction, because Argon2id is slow on purpose and would hold the number row.

**Reset PIN**, in one transaction: lock the `users` row, limited to riders, check that it is active, save the new hash, `must_change_pin` true, clear `pin_locked_at` and `failed_login_count`, `SessionRepository::endAll()`, record `pin_reset`.

**Mark inactive**, in one transaction:

1. Lock the `users` row, limited to riders
2. Check the status and the version
3. Count the open deliveries through `AssignmentLookup`. Make this the first normal read after the lock: in a MySQL transaction, a normal read can return what it was when the transaction began
4. Save, `SessionRepository::endAll()`, record `user_deactivated`

**Lock order everywhere:** rider, then order, then delivery list, then delivery requests by ID. Schedule uses the same order.

## `RiderLookup`, for other modules

Reads only, and uses no other module's service.

- `assignable()`: active riders with their availability, for screens 97 and 98
- `lockAssignable($id)`: inside a transaction. Gives the locked rider, or an error on `rider_id` when the rider does not exist, is inactive or is not available
- `forIds($ids)`: name, code and type, also of inactive riders, for old deliveries

## Code to reuse

Checked on 1 January 2027.

| For | Use |
| --- | --- |
| Rider codes | `App\Shared\Support\NumberSequence` |
| Mobile numbers | `UkMobile::normalize()`, `PATTERN` and `searchPatterns()` in `App\Domains\Patients\Support` |
| Ending sessions and tokens | `SessionRepository::endAll()` |
| Events | `AuthEventRepository::record()` |
| Saving a user | `UserRepository::save()`, which uses `forceFill()` |
| Hashing | `Hash::make()`. The driver is Argon2id |
| Search text, pages, UK date | `LikeSearch`, `PageMeta`, `UkDate` in `App\Shared\Support` |
| Version check | the pattern of `DeliveryRepository::saveNextVersion()` |
| A rider in a test | `User::factory()->rider()`. Extend it with a profile |
| Website | `ListTabs`, `PageButtons`, `ConfirmDialog`, `BaseDialog`, `ErrorBox`, `FormInput`, `FormSelect`, and the pattern of `deliveries/stores/deliveryList.js` |

`SessionRepository`, `UserRepository` and `AuthEventRepository` are in the Authentication domain. Use them from here: a second way to end sessions would be forgotten in one place.

SQLite ignores row locks. Test "assign and mark inactive at the same moment" on MySQL too, in a separate database.
