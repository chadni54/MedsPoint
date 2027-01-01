---
name: inventory-module
description: Requirements and build guide for the MedsPoint medicine inventory module (Module 06; Medicines and inventory wireframes, F17 and screens 149 to 162). Use whenever work touches medicine stock, available stock, stock units or pack sizes, stock in, stock out, stock adjustments or counts, stock history, minimum stock, reorder levels, low-stock alerts, the order list, safety buffer, forecast settings, patients due, stock in boxes, average consumption, projected demand, the date stock runs out, suggested reorder quantities, StockService or the stock_quantity column, in backend/ or frontend/, and when another module (medicines, orders, returns) reads, takes or puts back stock, or changes the unit of a medicine.
---

# Inventory module

Shows how much of each medicine the pharmacy has, by batch and expiry date, keeps a history of every change, and warns staff before a medicine runs out.

Example: 262 boxes of atorvastatin are due for repeat patients in the next 14 days. With a safety buffer of 20% that is 315. Only 120 are in stock, so it is low, and staff order 195.

**In scope:** stock levels, low stock, stock in, stock out, corrections, the history of changes, demand from due dates for 7, 15 and 30 days, the patients behind it, the order list, the safety buffer. Also batches and expiry dates, which are not in the wireframes (D2).

**Out of scope:** sending orders to a wholesaler, prices, several pharmacies or storage places. The medicines list belongs to Medicines, dispensing to Orders, returned packages to Returns, the notification (screen 164) to Notifications.

## Sources

1. "Medspoint - Medicines and inventory wireframes.pdf", received on 1 January 2027: F17 and screens 149 to 162. F16 and 142 to 148 are in `medicines-module`.
2. A short brief, "Module 06: Medicine Inventory", with a list of fields.

The module follows the wireframes, with the decisions in section D of open-points.md. There is no SRS. The INV IDs, tables and endpoints were made for this skill.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): INV-01 to INV-57 with their state, permissions, kinds of movement, the rules for demand and low stock, messages, acceptance tests
- [references/medicines-today.md](references/medicines-today.md): how medicines and stock worked before this module, and who uses them. Background only
- [references/data-and-api.md](references/data-and-api.md): tables, batches, how the old stock was moved over, how due patients are found
- [references/screens.md](references/screens.md): screens F17 and 149 to 162, and where the built pages differ
- [references/open-points.md](references/open-points.md): questions for the client and the user. Section D: wireframes against what is built

## Workflow

1. **Find the INV IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Inventory/`, `backend/app/Domains/Medicines/` and `frontend/src/modules/inventory/`. The endpoints are in `docs/modules/Inventory.md`.
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. Ask only about points that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add the domain to `DomainServiceProvider`.
5. **Test** each INV ID in `backend/tests/Feature/Inventory/`, using the acceptance tests in requirements.md. Freeze the time. Run the full suite, because Orders depends on the stock.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" need approval. Build them as written, but keep their numbers in `config/inventory.php`.

## Rules that are easy to break

**Changing stock**
- `StockService` is the only code that writes `stock_batches`. Each change saves the batch and one movement row in the same transaction. A number without a movement breaks the history.
- The stock of a medicine is the sum of its batches. There is no saved total: do not add one.
- Lock the medicine before any other read, and read its batches with a lock too, as `StockRepository::lock()` does. In MySQL, a normal read after an earlier one in the same transaction returns old numbers.
- Lock several medicines in ID order.
- Lock an order before its medicines, and use `OrderAccess::TRIES` there, as `DispensingService::finish()` does.
- Stock never goes below 0. Refuse with both numbers instead of saving 0.
- Dispensing takes stock once, at Finish. Do not add a second deduction at Packed or Delivered.
- Stock in and out send an amount, so a double click would count twice. Each form sends a `request_id`, which is unique in the table. The same ID again returns the first result.
- An adjustment sends the new count and the number the person saw. If the stock moved since, refuse with `STOCK_CHANGED`, as now.
- Never accept the stock left, the kind of movement or a forecast value from the client.
- Movements are never edited or deleted. A mistake is corrected with a new movement.

**Batches**
- "In stock" always means `Medicine::usableStock()`: without expired batches. A batch may be used on its expiry date.
- An expired batch can never be dispensed. It leaves with a stock out.
- Medspoint proposes the batch that expires first. Staff can choose others, and Finish saves what they chose. If a chosen batch has too little left, refuse. Never swap it for another one without telling them: the record must match what the patient got.
- One batch number of a medicine has one expiry date. Another date for it is a mistake on one of the two.
- Old stock has an empty batch number and no date. Keep both cases working.

**Units**
- All numbers of a medicine are in its own unit. Orders use that unit too: 30 tablets, not 1 pack.
- The wireframes count boxes, and orders count tablets. Never subtract one from the other. Save the unit, and turn it into boxes only to show and to compare (D1). A box is the pack size of the medicine.
- Stock in boxes is rounded down, and what a patient needs is rounded up. The other way round hides a shortage.
- Refuse a new unit once the medicine has a movement, an order or a GP request. 420 tablets must not become 420 packs.

**Demand and low stock**
- Requirements.md has the rules, and screens.md the numbers to test them with. All sums are in `StockDemand`, and the website repeats none of them, except "New stock" on the form.
- The buffer is rounded up, and worked out with whole numbers.
- Low means less than the total needed. Equal is In stock.
- The low stock rule always looks 14 days ahead, whatever the Forecast tab shows.
- Take the due date from the last dispensed supply, as `OrderRepository::dueSupplies()` does. With the newest order, the demand disappears while that order still waits for its boxes.
- Low stock is worked out when read and never saved. So a new buffer, a stock change and the next day all change it at once.

**Alerts**
- The stock state is worked out when read and never saved, like "Not enough stock" on an order. It clears by itself when stock arrives.
- "Not enough stock" on an order compares one order with the stock. "Low stock" compares the stock with what repeat patients need. They are different: keep both.
- An empty shelf without demand is "No stock", not "In stock", and not low either.
- A medicine without a pack size has no number of boxes. Say that the pack size is missing. Do not show it as In stock.

**Privacy and access**
- History links to an order by its code. Who gets which medicine is health data. Only screen 159 names patients, for people with `patients.view`. Nothing else here returns them, also not the forecast and the alerts.
- Notes are free text. Tell staff not to write patient names there, and keep notes out of logs.
- Riders get 403 on every endpoint here.

**Lists**
- Work out due supplies and last changes for all medicines with one query each, not one query for each medicine.
- Inactive medicines with stock stay visible, because the stock is still on the shelf. They get no reorder suggestion.

## What is built

INV-01 to INV-56, except the replaced ones, backend and website, on 1 January 2027. Not built:

- The notification of low stock (INV-57, screen 164): it needs the Notifications module, and its screen is not in the PDF
- Alerts by email (C3), suppliers (C4), stock that comes back (C7)

Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For |
| --- | --- | --- |
| Permissions, Medicines | built | everything |
| Orders: taking stock at Finish | built | INV-09 |
| End dates of dispensed supplies, in `order_items` | built | demand: INV-44, 48, 49 |
| Notifications | not built | INV-57. Leave it out, and show low stock on the page |
| Scheduler and mail | built, no mail account tried | only for alerts by email (open point C3) |
| Returns | built, without a change of stock | stock that comes back. Never put it back automatically |
| Suppliers, purchase orders | not planned | stock "on its way" cannot be subtracted from "To order". Tell the user |
| Dashboard | no widgets yet | alert count there: leave out |

List what is left out in the summary, with its INV IDs.

## Changes in other modules

Done on 1 January 2027.

- **Orders:** Finish dispensing takes stock by batch and can receive the batches that staff chose. The order page shows the batches, and warns when one expires before the supply ends. `OrderLookup::dueSupplies()` gives the patients who need a medicine again.
- **Medicines:** got a pack size. `stock_quantity`, its endpoint and the Change stock dialog are gone. The unit is protected.

Avoid a circle between modules: Orders uses `StockService`, and Inventory uses `OrderLookup`. `StockService` itself must use neither Orders nor `OrderLookup`.
