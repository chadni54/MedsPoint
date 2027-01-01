# Data and API

Built on 1 January 2027. The wireframes give no tables or endpoints. The answers in full are in `docs/modules/Packages.md`. Change a table with a new migration.

## Table `packages`

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `package_number` | unsigned integer | unique. Lists sort by it |
| `package_code` | varchar(20) | unique, made by the server, such as PK-1001 |
| `order_id` | uuid | required, unique, FK `orders.id` |
| `barcode` | varchar(50) | required, unique, capitals |
| `ready_at` | timestamp | when it was packed |
| `packed_by` | uuid | required, FK `users.id` |
| `created_at`, `updated_at` | timestamp | |

- **No status, no patient and no medicines.** Read them from the order. An order cannot be edited after dispensing starts, so its medicines stay the same.
- The ticks are not saved. They must all be set, so they hold no information.
- No event table: a package has one event, and the order has it as `packed`. Changing a barcode (B2) saves the old and new one in the event `barcode_changed` of the order.
- `number_sequences`: name `packages`, `last_number` 1000 (B5).
- Insert `packages.view` in the same migration and remove it in `down()`, as Orders does.
- **Never run `migrate:fresh`.** The local MySQL server is shared with other projects.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/packages/search` | `packages.view` | List and tab counts: `tab`, `status`, `search`, `days`, `order_id`, `page` |
| GET | `/packages/{package}` | `packages.view` | Package page |
| GET | `/packages/form/{order}` | `orders.dispense` | The form of screen 72. 409 if the order cannot be packed |
| POST | `/packages` | `orders.dispense` | Pack, with `throttle:package-writes` |
| PUT | `/packages/{package}/barcode` | `orders.dispense` | Change the barcode while Ready |

Body of `POST /packages`:

```json
{ "order_id": "uuid", "item_ids": ["uuid", "uuid"], "barcode": "7805001" }
```

- There is no endpoint for a status, and none to delete.
- A To pack row has `id`, `package_code` and `ready_at` null. Its key on the page is the order ID.
- Wrong fields give 422 with `errors` on `item_ids` and `barcode`. `NOT_DISPENSED` and `WRONG_STATUS` stay 409, as in Orders.
- `days` works as in `SearchOrdersRequest`: left out means 30, null means every date.

## Packing, step by step

In one transaction:

1. Lock the order. Check its status and `dispensed_at`.
2. Compare the sent item IDs with the order's items, as sets.
3. Check the barcode.
4. Move the order to Packed through the Orders module, which writes the event.
5. `NumberSequence::next('packages')`, then save the package.

Collect the problems of steps 2 and 3 before refusing. A `UniqueConstraintViolationException` becomes the barcode message, or "already packed" if the order has a package. Find out which by reading the rows again, not from the text of the exception.

## The list

One query from `orders`, left join `packages`, where `dispensed_at` is not null. The tabs are then conditions on the order's status, and To pack needs no second list. Do not build two lists and join them in PHP: the pages would be wrong.

Load the delivery requests of the page with one call to `DeliveryLookup`.

## Where other modules meet it

- **Orders:** `PackingService` checks, locks and moves the order, and writes the events. Only Packages calls it. `OrderPage.vue` links to the form and, once packed, to the package (`OrderPackage.vue`).
- **Deliveries:** `PackageLookup` tells whether an order has a package. `DeliveryLookup` gives the newest request of each order that is not cancelled.

## Code to reuse

| For | Use |
| --- | --- |
| Tabs, counts, date filter | the pattern of `OrderTab`, `OrderService::tabCounts()`, `SearchOrdersRequest` |
| Codes | `NumberSequence` |
| Search text | `App\Shared\Support\LikeSearch`, `PatientNameSearch` |
| NHS number | `NhsNumber::for()` in Patients |
| Pages | `PageMeta`, `ApiResponse`, `PageButtons.vue` |
| Progress | `ProgressSteps.vue`. 74 has the steps of `OrderProgress.vue` with other texts |
| Full width fields | `FormInput` passes `class` to the input. Wrap it in a `div` |

SQLite ignores row locks. Test the two races on MySQL too, in a separate database.
