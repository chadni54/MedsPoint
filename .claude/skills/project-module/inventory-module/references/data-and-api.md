# Data and API

Built on 1 January 2027. The endpoints, fields and errors are in `docs/modules/Inventory.md`. This file explains the tables and the reasons behind them.

## Where the code is

| Part | Place |
| --- | --- |
| Changing stock | `Inventory/Services/StockService`, used by Orders too |
| Lists, details, usage | `Inventory/Services/InventoryService` |
| Forecast, without database access | `Inventory/Support/StockForecast` |
| Which batches to propose | `Inventory/Support/BatchPicker` |
| Order of the states | `Inventory/Enums/StockState` |
| Stock of one medicine | `Medicine::usableStock()`, `expiredStock()`, `expiringStock()`, `stockOnShelf()` |

## Tables

**`medicines`** got `pack_size`, `minimum_stock` and `reorder_level`, all empty at first. `stock_quantity` was removed.

**`stock_batches`**: `id`, `medicine_id`, `batch_number`, `expires_on`, `quantity`.

- Unique on `medicine_id` with `batch_number`. The number is saved in capitals.
- An empty number is the stock from before batches. It is an empty string, not null, so the unique index allows it only once for each medicine.
- A batch that is used up stays with quantity 0, and can be filled again.

**`stock_movements`** (only added to): `id`, `medicine_id`, `batch_id`, `kind`, `quantity_change`, `stock_after`, `reason`, `reference`, `note`, `order_item_id`, `request_id`, `done_by`, `created_at`.

- Unique on `order_item_id` with `batch_id`, so that an order cannot take the same batch twice.
- Unique on `request_id`, so that a form is saved once.
- `stock_after` counts everything on the shelf, expired batches included.

MySQL has check constraints for the levels, pack size, reasons and orders. SQLite, used in tests, does not.

**Rule to keep:** the movements of a batch add up to its quantity. `InventoryTestCase::assertHistoryExplainsTheStock()` checks this.

## How the old stock was moved

1. Dispensed orders became `dispensed` movements without a batch, so that the forecast has past usage. Items in another unit than the medicine has now were left out.
2. The stock of each medicine became one batch without a number or date, with an `opening` movement.

`stock_after` of the rows before `opening` does not follow on, because manual changes were not recorded then. Rolling back adds the batches up into `stock_quantity` again, and loses batches, levels and history.

## Design choices

- The list works out every medicine and then cuts the page, because the state depends on the forecast. It uses a fixed number of queries. Measure before adding a cache.
- Usage is grouped by UK day in PHP, because MySQL and SQLite turn UTC into UK days differently.
- The local MySQL server also holds other projects. Never use `migrate:fresh`, `migrate:refresh` or `db:wipe`.

## Tests

- SQLite ignores row locks. On 1 January 2027, simultaneous stock in, two orders for the same stock, and reading after the lock were tested on MySQL 8.0 with separate processes. Repeat this after a change to locking.
- `Medicine::factory()->withStock()` makes a batch without a movement. That is fine for Orders. Inventory tests go through the API.
