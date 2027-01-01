# Data and API

The endpoints are in `docs/modules/Medicines.md`.

## Table `medicines`

| Column | Type | Note |
| --- | --- | --- |
| `id` | uuid | |
| `product_code` | varchar(20), unique | |
| `rxweb_product_ref` | varchar(50), null, unique | |
| `dmd_code` | varchar(18), null, unique | Text, not a number: JavaScript cannot hold 18 digits |
| `name` | varchar(150) | |
| `product_name` | varchar(150), empty string when none | |
| `strength` | varchar(50), empty string when none | |
| `dosage_form` | varchar(40), null for medicines from before | |
| `unit` | varchar(20), `MedicineUnit` | |
| `pack_size` | unsigned integer, null | |
| `unique_key` | varchar(500), unique | |
| `is_active` | boolean | |
| `created_by` | uuid, null, FK `users.id` | Null for medicines from before |
| `minimum_stock`, `reorder_level` | unsigned integer, null | Not used any more. To be dropped in their own migration (Inventory D6) |

There is no stock column. The stock is the sum of `stock_batches`.

## The three keys

| Key | Made of | Used for |
| --- | --- | --- |
| `unique_key` | name, strength, unit, product name, dosage form and pack size, without case and spaces | the same row twice in the list |
| `medicine_key`, from `nameKey()` | name and strength, in small letters | the same treatment twice for one patient, in GP requests, orders and reminders. Also their search |
| `medicine_id` | uuid | stock, and the same row twice on one order |

`unique_key` is worked out in the `saving` event of the model. A query builder update skips it.

`medicine_key` is a saved copy in `gp_request_items`, `order_items` and `reminder_medicines`. Changing `nameKey()` breaks the match with old rows, unless a migration works them all out again.

Because a product name is not in `medicine_key`, somebody who types a brand as the medicine name ("Losec") defeats the check. The form must explain the two fields: the placeholders of screen 144 do that.

## Migration

`2027_01_01_130000_add_product_fields_to_medicines_table` gave existing medicines a product ID in order of creation, and added two empty parts to each `unique_key`. It also added `product_name` and `dosage_form` to `order_items`. Undoing it stops with a message when two medicines differ only in the new fields. It was tried both ways on MySQL 8.

Add a new migration for changes. The local MySQL server also holds other projects: never use `migrate:fresh`, `migrate:refresh` or `db:wipe`.

`2027_01_01_220000_align_medicines_with_the_wireframes` added `dmd_code`, `created_by` and the two permissions, turned MED-1001 into MD-3001 (each number plus 2000, the sequence too), and added the pack size to each `unique_key`. It was tried both ways on MySQL 8.

`product_name`, `strength`, `dosage_form` and `pack_size` stay empty or null in the table for old medicines. Only the request makes them required, and the website leaves them out of a PATCH when they were and are empty.

## Endpoints

| Method | Path | Access |
| --- | --- | --- |
| GET | `/medicines` | `choose-medicines`. All medicines, no pages |
| GET | `/medicines/{id}` | `medicines.view`. With `added_by` |
| POST | `/medicines` | `medicines.manage` |
| PATCH | `/medicines/{id}` | `medicines.manage`. Only the fields that are sent |

- Field names are in snake_case, as in the table. `product_code` and `stock_quantity` are only in answers.
- There is no delete.
- Field errors are 422, all together.
- On a unique violation, the service looks for another medicine with the reference or code to choose between `rxweb_product_ref`, `dmd_code` and `name`.
- An unhandled duplicate-key error writes its values to the log. Medicines are not personal data, but catch it anyway.
- Editing locks the medicine first, because stock in and dispensing lock it too.

## Who uses a medicine

| Module | How |
| --- | --- |
| GP requests | `RequestMedicines` copies and checks. Compares `nameKey()`, so tablets and capsules of one strength count as the same. Emails name and strength to the GP |
| Orders | `OrderMedicines` copies and checks. Compares `medicine_id`. `DispensingService` takes the stock |
| Reminders | copies from the patient's orders. Its form sends `medicine_id`, but does not choose from this list. Compares `medicine_key` |
| Inventory | batches, movements and demand for each `medicine_id` |

`MedicineService` asks Inventory, Orders and GP requests whether a medicine is used, through `StockRepository`, `OrderLookup` and `RequestLookup`. These must not need `MedicineService` themselves.

`MedicineFactory` makes test medicines. Give every new required column a value there.
