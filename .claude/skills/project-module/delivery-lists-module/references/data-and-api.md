# Data and API

Built on 1 January 2027. This is the design from before: where it differs, the code and `docs/modules/` are right. The wireframes give no tables or endpoints. This design follows the Deliveries module.

## Tables

**`delivery_lists`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `list_number` | unsigned integer | unique. Lists sort by it |
| `list_code` | varchar(20) | unique, made by the server, such as DL-101 |
| `delivery_type` | varchar(20) | `normal`, `same_day` |
| `delivery_date` | date | required |
| `created_by` | uuid | required, FK `users.id` |
| `created_at`, `updated_at` | timestamp | |

Index `(delivery_type, delivery_date)`. There is no status, no rider and no number of deliveries: all three are worked out.

**`delivery_requests`**, new column: `delivery_list_id` uuid, optional, FK `delivery_lists.id`, with an index.

**`delivery_list_events`** (only added to): `id` bigint, `delivery_list_id` FK, `event` varchar(40) (`created`, `deliveries_added`, `delivery_removed`), `details` JSON with request IDs only, `done_by` FK `users.id`, `created_at`.

- `number_sequences`: name `delivery_lists`, `last_number` 100. The first list is DL-101 (open point C1).
- Permission `deliveries.assign`, module `deliveries`. The migration of Schedule uses it too: add it only once.
- Write new migrations. **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`. Changes also have `throttle:delivery-list-writes`, 60 a minute. Limit the IDs with `whereUuid`.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/delivery-lists/search` | `deliveries.view` | Lists and tab counts: `tab`, `search`, `date`, `rider_id`, `status`, `page` |
| GET | `/delivery-lists/{list}` | `deliveries.view` | One list with its deliveries |
| GET | `/delivery-lists/choices` | `deliveries.assign` | Requests that can be added: `type`, `date`. At most 200, with a note when there are more (N) |
| POST | `/delivery-lists` | `deliveries.assign` | Create |
| POST | `/delivery-lists/{list}/deliveries` | `deliveries.assign` | Add `delivery_ids` |
| DELETE | `/delivery-lists/{list}/deliveries/{delivery}` | `deliveries.assign` | Remove from the list. The request itself stays |

- There is no endpoint for a status, and none to delete a list.
- Put the route `choices` before `{list}`. `whereUuid` also keeps them apart.

**Create**

```json
{ "delivery_type": "normal", "delivery_date": "2026-12-28", "delivery_ids": ["uuid", "uuid"] }
```

Validate `delivery_ids` as `array`, `min:1`, `max:50`, and each item as `uuid` and `distinct`. Then check in the service, not with `exists` rules: one query with a lock for all of them.

Error codes, all 409: `WRONG_STATUS`, `LAST_DELIVERY`. A request that cannot be added is a 422 on `delivery_ids`, with the codes of the requests. For an ID that does not exist, say only "Choose again.".

## Steps

**Create**, in one transaction:

1. Set the date for a same-day list
2. `DeliveryService::lockForList($ids)` locks the requests, ordered by ID
3. Check each one: found, Scheduled, no list, no rider, a package, and the type and date of the list
4. `NumberSequence::next('delivery_lists')`, save the list, set `delivery_list_id`, write the event

**Add** and **remove** lock the list first, then the requests.

**Lock order everywhere:** rider, then order, then delivery list, then delivery requests by ID. Schedule and Riders use the same order.

## Changes in the Deliveries module

- `DeliveryService` gets the methods that set and clear `delivery_list_id`. Only it writes to `delivery_requests`.
- `cancel()` clears the column. `edit()` clears it when the type or date changes.
- Both already lock the request and nothing else, so they do not lock the list. Counting the deliveries of a list therefore never comes from a saved number.
- Setting or clearing the list does not change `version`. Otherwise, someone who edits the note gets a conflict because a colleague made a list (N).
- Add the list ID to `DeliveryRequestEvent` as `listed` and `unlisted`, so that the history of the request shows it (N).

## Working out the status

In SQL, for the filter and the page, join the requests and group by list. Use counts with bindings or constants only, never text from the request:

```sql
case
  when sum(status = 'out_for_delivery') > 0 then 'out_for_delivery'
  when sum(status = 'scheduled') > 0 then 'scheduled'
  when sum(status = 'rider_assigned') > 0 then 'rider_assigned'
  else 'delivered'
end
```

`sum(status = '...')` works in MySQL and SQLite. Lists without requests are left out by the join, which is LIST-26.

## Code to reuse

Checked on 1 January 2027.

| For | Use |
| --- | --- |
| Codes | `NumberSequence` |
| Which dates are allowed | `DeliveryDates::first()` and `last()` |
| Type | `DeliveryType` |
| Package of each request | `PackageLookup::forOrders()` |
| Patient name to show | `DeliveryRequest::currentPatient()`, with `patient.mainRecord` loaded |
| Search text, pages, UK date | `LikeSearch`, `PageMeta`, `UkDate` |
| Website | `ListTabs`, `PageButtons`, `ErrorBox`, `DeliveryStatus.vue`, and the pattern of `deliveries/stores/deliveryList.js` |

`deliveryList.js` is already the store for the page of delivery requests. Give the new store another name, such as `deliveryListsPage.js`.

SQLite ignores row locks. Test two staff with the same request on MySQL too, in a separate database.
