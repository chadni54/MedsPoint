# Data and API

Built on 1 January 2027. The endpoints are in `docs/modules/Medicines.md`.

## Table `medicines`

| Column | Type | Note |
| --- | --- | --- |
| `id` | uuid | |
| `product_code` | varchar(20), unique | |
| `rxweb_product_ref` | varchar(50), null, unique | |
| `name` | varchar(150) | |
| `product_name` | varchar(150), empty string when none | |
| `strength` | varchar(50), empty string when none | |
| `dosage_form` | varchar(40), null for medicines from before | |
| `unit` | varchar(20), `MedicineUnit` | |
| `pack_size` | unsigned integer, null | |
| `unique_key` | varchar(500), unique | |
| `is_active` | boolean | |
| `minimum_stock`, `reorder_level` | unsigned integer, null | Belong to Inventory: never write them here |

There is no stock column. The stock is the sum of `stock_batches`.

## The three keys

| Key | Made of | Used for |
| --- | --- | --- |
| `unique_key` | name, strength, unit, product name and dosage form, without case and spaces | the same row twice in the list |
| `medicine_key`, from `nameKey()` | name and strength, in small letters | the same treatment twice for one patient, in GP requests, orders and reminders. Also their search |
| `medicine_id` | uuid | stock, and the same row twice on one order |

`unique_key` is worked out in the `saving` event of the model. A query builder update skips it.

`medicine_key` is a saved copy in `gp_request_items`, `order_items` and `reminder_medicines`. Changing `nameKey()` breaks the match with old rows, unless a migration works them all out again.

Because a product name is not in `medicine_key`, somebody who types a brand as the medicine name ("Losec") defeats the check. The form must explain the two fields.

## Migration

`2027_01_01_130000_add_product_fields_to_medicines_table` gave existing medicines a product ID in order of creation, and added two empty parts to each `unique_key`. It also added `product_name` and `dosage_form` to `order_items`. Undoing it stops with a message when two medicines differ only in the new fields. It was tried both ways on MySQL 8.

Add a new migration for changes. The local MySQL server also holds other projects: never use `migrate:fresh`, `migrate:refresh` or `db:wipe`.

## Endpoints

| Method | Path | Access |
| --- | --- | --- |
| GET | `/medicines` | `choose-medicines`. All medicines, no pages |
| POST | `/medicines` | `settings.manage` |
| PATCH | `/medicines/{id}` | `settings.manage`. Only the fields that are sent |

- Field names are in snake_case, as in the table. `product_code` and `stock_quantity` are only in answers.
- There is no delete.
- Field errors are 422, all together.
- On a unique violation, the service looks for another medicine with the reference to choose between `rxweb_product_ref` and `name`.
- An unhandled duplicate-key error writes its values to the log. Medicines are not personal data, but catch it anyway.
- Editing locks the medicine first, because stock in and dispensing lock it too.

## Who uses a medicine

| Module | How |
| --- | --- |
| GP requests | `RequestMedicines` copies and checks. Compares `nameKey()`, so tablets and capsules of one strength count as the same. Emails name and strength to the GP |
| Orders | `OrderMedicines` copies and checks. Compares `medicine_id`. `DispensingService` takes the stock |
| Reminders | copies from the patient's orders. Its form sends `medicine_id`, but does not choose from this list. Compares `medicine_key` |
| Inventory | batches, movements and levels for each `medicine_id` |

`MedicineService` asks Inventory, Orders and GP requests whether a medicine is used, through `StockRepository`, `OrderLookup` and `RequestLookup`. These must not need `MedicineService` themselves.

`MedicineFactory` makes test medicines. Give every new required column a value there.
