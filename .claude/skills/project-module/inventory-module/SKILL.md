---
name: inventory-module
description: Requirements and build guide for the MedsPoint medicine inventory module (Module 06). Use whenever work touches medicine stock, available stock, stock units or pack sizes, stock in, stock out, stock adjustments or counts, stock history, minimum stock, reorder levels, low-stock alerts, average consumption, projected demand, the date stock runs out, suggested reorder quantities, StockService or the stock_quantity column, in backend/ or frontend/, and when another module (medicines, orders, returns) reads, takes or puts back stock, or changes the unit of a medicine.
---

# Inventory module

Shows how much of each medicine the pharmacy has, by batch and expiry date, keeps a history of every change, and warns staff before a medicine runs out.

Example from the brief: 100 packs in stock and 10 used each day last about 10 days. Medspoint sees this and warns the pharmacy early.

**In scope:** batches and expiry dates, stock in, stock out, adjustments, history, minimum stock and reorder level, average consumption, projected demand, run-out date, suggested reorder quantity, low-stock alert.

**Out of scope:** sending orders to a supplier, prices, several pharmacies or storage places. The medicines list belongs to Medicines, dispensing to Orders, returned packages to Returns.

**Sources are thin.** The only source is a short brief with a list of fields. There is no SRS and there are no wireframes. The brief says that the real forecasting rules will be agreed with MedPoint in the discovery phase. The INV IDs, formulas, permissions, tables, endpoints and screens were made for this skill. If an SRS or wireframes arrive, they win: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): INV-01 to INV-41, permissions, kinds of movement, forecast formulas, stock states, messages, acceptance tests
- [references/medicines-today.md](references/medicines-today.md): how medicines and stock worked before this module, and who uses them. Background only
- [references/data-and-api.md](references/data-and-api.md): tables, batches, how the old stock was moved over, errors
- [references/screens.md](references/screens.md): the screens as built
- [references/open-points.md](references/open-points.md): questions for the client and the user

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
- `StockService` is the only code that writes `stock_batches`. Each change saves the batch and one movement row in the same transaction. A number without a movement breaks the history and the forecast.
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
- The brief counts packs, and orders count tablets. Never subtract one from the other. The pack size only helps to type stock in. The website shows the total before it is saved.
- Refuse a new unit once the medicine has a movement, an order or a GP request. 420 tablets must not become 420 packs.

**Forecast**
- All sums are in one class, `StockForecast`, used by the list, the details and the alert. Do not repeat them in the website.
- Only dispensed stock counts as consumption. A large write-off of expired stock must not look like demand.
- Divide by calendar days, not by days with usage. Leave out today, because it is not over.
- No usage, or too little history, gives no run-out date. Show "Not enough history", never 0 days, today's date or a division by zero.
- Do not round the average before using it in another sum. Round only for display.
- A run-out date is an estimate. Write "about" in the texts.
- Days are UK days. Use `UkDate`, and turn the limits into UTC for the query.

**Alerts**
- The stock state is worked out when read and never saved, like "Not enough stock" on an order. It clears by itself when stock arrives.
- "Not enough stock" on an order compares one order with the stock. "Low stock" compares the stock with its levels. They are different: keep both.
- A medicine without levels is "Levels not set". Do not invent levels, and do not show it as fine.

**Privacy and access**
- History links to an order by its code. Never show or return the patient here: who gets which medicine is health data.
- Notes are free text. Tell staff not to write patient names there, and keep notes out of logs.
- Riders get 403 on every endpoint here.

**Lists**
- Work out usage and waiting orders for the whole page with grouped queries, not one query for each medicine.
- Inactive medicines with stock stay visible, because the stock is still on the shelf. They get no reorder suggestion.

## What can be built now

**State:** built on 1 January 2027, backend and website. Decisions are in open-points.md. Not built: alerts by email (C3), suppliers (C4), stock that comes back (C7).

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For |
| --- | --- | --- |
| Permissions, Medicines | built | everything |
| Orders: taking stock at Finish | built | INV-09, consumption |
| Scheduler and mail | built, no mail account tried | only for alerts by email (open point C3) |
| Returns | built, without a change of stock | stock that comes back. Never put it back automatically |
| Suppliers, purchase orders | not planned | stock "on its way" cannot be subtracted from the suggestion. Tell the user |
| Dashboard | no widgets yet | alert count there: leave out |

List what is left out in the summary, with its INV IDs.

## Changes in other modules

Done on 1 January 2027.

- **Orders:** Finish dispensing takes stock by batch and can receive the batches that staff chose. The order page shows the batches, and warns when one expires before the supply ends. `OrderLookup::waitingQuantities()` gives what waiting orders need.
- **Medicines:** got a pack size. `stock_quantity`, its endpoint and the Change stock dialog are gone. The unit is protected.

Avoid a circle between modules: Orders uses `StockService`, and Inventory uses `OrderLookup`. `StockService` itself must use neither Orders nor `OrderLookup`.
