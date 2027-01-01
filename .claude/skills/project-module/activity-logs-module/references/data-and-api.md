# Data and API

A design, not built yet. Code facts were checked on 1 January 2027. It follows the suggestion of open point A1.

## Why a new table

The history is in 16 places today, in different forms:

| Place | Form |
| --- | --- |
| `auth_events` | event, account, `done_by`, details, IP address |
| `order_events`, `gp_request_events`, `delivery_request_events`, `delivery_list_events`, `reminder_events` | event, `done_by`, details |
| `medicine_events`, `gp_surgery_events` | event, `done_by`, details as field => `old` and `new` |
| `patient_changes` | one row for each field, with values |
| `patient_exports`, `patient_imports` | person, number of rows |
| `stock_movements` | kind, reason, `done_by` |
| `reminder_setting_changes` | old and new settings |
| `delivery_assignments`, `delivery_failures`, `delivery_returns` | person and time in columns |

None has the person's role at that time. Reading all of them in one list, sorted and filtered, means one large UNION without a useful index. So: one table for this page. The old tables stay, because other pages and rules use them.

## Table `activity_logs`

| Column | Type | Rule |
| --- | --- | --- |
| `id` | bigint | PK, also the order within a second |
| `occurred_at` | timestamp | set by the server |
| `user_id` | uuid | FK `users.id`, empty for Medspoint and for an unknown user |
| `user_name` | varchar(120) | copy |
| `user_type` | varchar(30) | copy, empty without a user |
| `module` | varchar(30) | from `ActivityModule` |
| `action` | varchar(40) | from `ActivityAction` |
| `record_type` | varchar(30) | for the link, empty without a record |
| `record_id` | uuid | empty without a record |
| `record_label` | varchar(120) | copy: PK-2004, DR-3110, PT-1001, or the name of a staff user |
| `changes` | json | list of `field`, `before`, `after`, `is_hidden` |

- No IP address and no `updated_at`. The IP address stays in `auth_events`.
- `record_id` has no foreign key: it points to many tables. Nothing is deleted, so it stays right.
- Indexes: `(occurred_at, id)`, `(user_id, occurred_at)`, `(module, occurred_at)`, `(action, occurred_at)`.
- Names for a patient are the code PT-1001, never the person's name.
- The model refuses `updating` and `deleting`.
- Write a new migration. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

## Endpoints

Under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`, `can:activity_logs.view`.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/activity-logs/search` | List: `search`, `user_id`, `module`, `action`, `days`, `page`. Without `changes` |
| GET | `/activity-logs/{id}` | One entry, `whereNumber` |
| GET | `/activity-logs/filters` | Users, modules and actions for the lists |

- `days` is one of 1, 7, 30, 365. There is no "all dates".
- `user_id` can be the word `system`.
- The IDs of entries are numbers and can be guessed. That is fine only because everybody with the permission may see every entry.
- There is no endpoint to write, and no export.

`auth-module` has `GET /activity-logs` in its list. Use the ones here.

## The recorder

`ActivityRecorder::record(ActivityAction $action, ?User $by, ?ActivityRecord $record = null, array $changes = [])` in `ActivityLogs/Services/`. It must be called inside a transaction: check `DB::transactionLevel() > 0` and throw otherwise. Sign out and failed sign ins without an account need a transaction around them too.

It uses no other module, so each module can use it without a circle.

**Fields whose values may be stored**

| Module | Fields |
| --- | --- |
| Users and roles | name, email address, role, status, permissions |
| Settings | everything on the page |
| Riders | name, rider type, status. Contact number: "Changed" |
| Medicines, Inventory | everything, except a note |
| Orders, GP requests, Reminders | status and dates |
| Deliveries | date, time slot, delivery type, rider, list, status |
| Patients | status, prescription type. Everything else: "Changed" |

## Map from events to entries

| Module | Where it is saved now | Action taken | Record |
| --- | --- | --- | --- |
| Account | `auth_events`: `login_ok`, `logout`, `login_failed`, `login_blocked`, `password_reset_requested`, `password_reset`, `password_changed`, `user_updated` by the person | Logged in, Logged out, Failed login, Login blocked, Asked for a reset link, Reset password, Changed password, Changed own profile | dash |
| Users and roles | `auth_events`: `user_created`, `user_invited`, `user_updated`, `user_type_changed`, `user_activated`, `user_deactivated`, `permissions_changed` | Added user, Sent invite, Changed user, Changed role, Made active, Marked inactive, Changed permissions | name of the user or role |
| Riders | the same codes for a rider, and `pin_reset` | Added rider, Changed rider, Made active, Marked inactive, Reset PIN | RD-1001 |
| Patients | `patient_changes` by its `source`, `patient_exports`, `patient_imports` | Added, Changed, Added address, Linked records, Exported, Imported | PT-1001, or the number of rows |
| Reminders | `reminder_events`, `reminder_setting_changes` | Added, Changed date, Sent, Recorded reply, Closed, Changed settings | PT-1001 |
| GP requests | `gp_request_events` | Created, Changed, Sent, Email failed, Saved decision, Corrected decision, Told patient | GPR-0001 |
| Orders | `order_events` | Entered, Changed, Started dispensing, Finished dispensing | ORD-1246 |
| Packages | `order_events`: `packed`, `barcode_changed` | Packed, Changed barcode | PK-2004 |
| Medicines | `medicine_events` | Added, Changed | MD-3001 |
| Inventory | `stock_movements`, except `dispensed` and `opening` | Added stock, Took stock out, Corrected stock, Changed batch, Changed settings | MD-3001 |
| Deliveries | `delivery_request_events`: `created`, `edited`, `cancelled`, `out_for_delivery`, `delivered`, `delivered_to_neighbour`, `rider_cancelled` | Created, Changed, Cancelled, Picked up, Delivered, Cancelled before pickup | DR-3110 |
| Delivery lists | `delivery_list_events` | Created, Added deliveries, Removed delivery | its code |
| Schedule | `delivery_request_events`: `rider_assigned`, `reassigned`, `unassigned` | Assigned rider, Changed rider, Removed rider | DR-3110 |
| Failed deliveries | `delivery_request_events`: `failed`, `rescheduled`, `return_started` | Recorded failure, Rescheduled, Started return | DR-3104 |
| Returns | `delivery_request_events`: `brought_back`, `returned` | Brought back, Confirmed return | PK-2004 |
| Settings | `gp_surgery_events` | Added GP surgery, Changed GP surgery, Changed SMS and email | name of the surgery |

## One action, one entry

These save more than one event. Record at the one in bold:

| Action | Events | Entry |
| --- | --- | --- |
| A delivery fails | `failed` of the request, `delivery_failed` of the order | **the request** |
| Reschedule | `rescheduled` of the request, `delivery_rescheduled` of the order, maybe an assignment | **the request** |
| Add to or remove from a list | `deliveries_added` or `delivery_removed` of the list, `listed` or `unlisted` of each request | **the list** |
| Finish dispensing | `dispensing_finished`, and a stock movement for each batch | **the order** |
| Assign several deliveries at once | one event for each request | **each request**: each is a record of its own |
| Edit a patient | one row for each field | **one entry** with all fields |
| Import patients | a record of each patient | **the import** |
| Block after the last wrong password | `login_failed`, `login_blocked` | **both**: they are two facts |

So do not hook the recorder into the event repositories without this list, and never copy the old tables with a trigger.

## Older history

The old tables have events from before this module. A migration can copy them, but the role at that time is not known, and the count starts from the go-live date anyway. Suggestion: do not copy. The old tables keep them (open point B3).

## Website

- Module `frontend/src/modules/activity-logs/`, routes `activity-logs` and `activity-logs/:id`, `meta.permission: 'activity_logs.view'`.
- `navigation.js`: "Activity logs" in the group "Admin", after Settings.
- Names of actions and fields come from the server with the entry, so that a new action needs no change in the website.

## Code to reuse

| For | Use |
| --- | --- |
| Search text, UK days, pages | `LikeSearch`, `UkDate::startOfDaysAgo()`, `PageMeta` |
| List with filters | `FilteredList.vue`, `stores/listFilters.js`, `PageButtons.vue` |
| A list of filters that is checked | `SearchHistoryRequest` and `HistoryFilters` of Delivery history |
| Before and after in the old events | `details` is `old` and `new` in `auth_events`, and a list of two values in `order_events`. Do not mix them up |
