# Medicines and stock before this module

How it was at commit 27ca8b4, on 1 January 2027, before Inventory was built. It explains why the module is as it is. For the code now, read the code and `docs/modules/`.

## The medicines list

Table `medicines`, domain `backend/app/Domains/Medicines/`:

| Column | Notes |
| --- | --- |
| `id` | uuid |
| `name`, `strength` | strength is an empty string when there is none |
| `unit` | `MedicineUnit`: tablets, capsules, sachets, inhalers, patches, suppositories, injections, packs, ml, g |
| `unique_key` | name, strength and unit without case and spaces. Unique |
| `is_active` | medicines are never deleted |
| `stock_quantity` | unsigned integer, starts at 0. One number for the whole pharmacy |

- There is no pack size, minimum, reorder level, supplier, batch or expiry date.
- Omeprazole 20 mg as tablets and as capsules are two medicines, each with its own stock. `nameKey()` is the same for both.

| Endpoint | Permission |
| --- | --- |
| `GET /medicines` | Gate `choose-medicines`: `gp_requests.view`, `orders.edit` or `settings.manage` |
| `POST /medicines`, `PATCH /medicines/{id}` | `settings.manage` |
| `PUT /medicines/{id}/stock` | `settings.manage` |

Website: `frontend/src/modules/medicines/`, one page at `settings/medicines` with a Change stock dialog, under Manage in the sidebar.

## Who uses a medicine

| Module | How | Stock |
| --- | --- | --- |
| GP requests | `gp_request_items` copies name, strength and unit. `RequestMedicines` refuses inactive and repeated medicines | not used |
| Orders | `order_items` has the same copies, `quantity`, `days_of_supply`, `ends_on` and `stock_left`. One row for each medicine in an order | reads it, and takes it at Finish |
| Reminders | reads the medicines and end dates of orders | not used |
| Patients | no own medicines. They come from orders | not used |

`medicine_id` links to the list. The copies keep old orders unchanged when a medicine is renamed.

## How stock changes

`Medicines\Services\StockService` has all of it:

- `change()`: the Change stock dialog. Refuses with `STOCK_CHANGED` if the number moved since the person saw it
- `lock()` then `take()`: `Orders\Services\DispensingService::finish()`, in one transaction that locks the order first

Starting an order only looks at the stock. `Order::shortages()` compares each order with the full stock, so two waiting orders can both show "In stock" for the same tablets. Finish checks again. This was decided (orders B17).

## Gaps that matter here

| # | Gap | Effect | Answer |
| --- | --- | --- | --- |
| 1 | Change stock keeps no history: no person, time, old number or reason | Nobody can explain a difference. No usage except through orders | INV-14 |
| 2 | `PATCH /medicines/{id}` accepts a new unit while there is stock or an open order | 420 tablets become 420 packs, and orders in tablets are compared with packs | INV-20. A fault today, also without this module |
| 3 | Only Administrators can change stock. Pharmacy staff see "Not enough stock" without the link to the stock | Staff who receive the medicines cannot enter them | New permissions, open point C1 |
| 4 | The brief counts packs, orders count tablets | Stock typed in packs is wrong by the pack size | Open point B1 |
| 5 | No warning before an order is short | Staff notice only when an order waits | INV-25 |
| 6 | `docs/modules/Medicines.md` promises deliveries, batches and expiry dates with Inventory. The brief has no batch or expiry field | Scope is unclear | Open point B3 |

## Useful data that already exists

- **Usage:** `orders.dispensed_at` with `order_items.quantity` is a full record of dispensed stock. The migration can copy it, so a forecast need not wait for weeks of new history.
- **Waiting orders:** items of orders with `dispensed_at` empty.
- **Future repeats:** `order_items.ends_on` on Repeat orders shows when patients probably need more.
- **Helpers:** `UkDate`, `PageMeta`, `LikeSearch`, `ApiException` with an `errorCode`, and `BaseDialog`, `FormInput`, `useFormSubmit` in the website.
