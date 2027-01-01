# Requirements

From the brief "Module 06: Medicine Inventory", given in chat on 1 January 2027. The INV IDs were made for this skill.

Basis: **B** in the brief. **C** already true in the code or decided in another module's skill. **N** proposed here and needs approval. **B/N** the field is in the brief, but its rule is not.

## Contents

- Fields of the brief
- Permissions
- Kinds of movement
- Forecast formulas
- Stock states
- Requirements
- Messages
- Acceptance tests

## Fields of the brief

| Field in the brief | Here | Typed or worked out |
| --- | --- | --- |
| Available Stock | `stock_quantity`: the sum of the batches that have not expired | worked out |
| Stock Unit | `medicines.unit` | typed in Medicines |
| Minimum Stock | `minimum_stock` | typed |
| Reorder Level | `reorder_level` | typed |
| Stock In, Stock Out, Stock Adjustment | movements | typed |
| Historical Usage | movements of kind `dispensed` | worked out |
| Average Consumption | `average_daily_use` | worked out |
| Projected Demand | `projected_demand` | worked out |
| Estimated Depletion Date | `runs_out_on` | worked out |
| Suggested Reorder Quantity | `suggested_quantity` | worked out |
| Low-stock Alert | `state` | worked out |

## Permissions

All proposed (N, open point C1). Today only `settings.manage`, which Administrators have, can change stock.

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `inventory.view` | List, details, history | yes | yes | yes | never |
| `inventory.edit` | Stock in and stock out | yes | yes | no | never |
| `inventory.adjust` | Adjustments, minimum stock and reorder level | yes | yes | no | never |

## Kinds of movement

| Code (N) | Label | Change | Made by | Counts as consumption |
| --- | --- | --- | --- | --- |
| `opening` | Opening stock | sets the start | the migration | no |
| `stock_in` | Stock in | + | staff | no |
| `dispensed` | Dispensed | − | Finish dispensing | yes |
| `stock_out` | Stock out | − | staff, with a reason | no |
| `adjustment` | Adjustment | + or − | staff, with a reason | no |
| `batch_corrected` | Batch corrected | 0 | staff, for another number or date | no |

Reasons (N):

- Stock out: `expired`, `damaged`, `returned_to_supplier`, `other`
- Adjustment: `count`, `entry_mistake`, `other`
- `other` needs a note.

## Forecast formulas

**All proposed (N).** The brief leaves the rules to the discovery phase (open point B2). The numbers are in `config/inventory.php`:

| Setting | Start value | Meaning |
| --- | --- | --- |
| `usage_days` | 30 | days looked back |
| `min_history_days` | 14 | fewer days of history give no forecast |
| `lead_days` | 7 | days from ordering to receiving |
| `cover_days` | 30 | days that a new order must last |

With:

- `days` = full UK days of history, at most `usage_days`, ending yesterday. History starts on the first movement of the medicine.
- `used` = quantity dispensed in those days
- `waiting` = quantity on orders that are not dispensed yet

| Value | Formula |
| --- | --- |
| Average daily use | `used / days` |
| Days left | `floor(stock × days / used)` |
| Runs out on | today + days left: the first day that may not be covered |
| Projected demand | the larger of `ceil(used × cover_days / days)` and `waiting` |
| Suggested quantity | `max(0, projected demand + minimum stock − stock)` |

A minimum that is not set counts as 0 in the last row.

Worked example, on 1 January 2027: stock 100, 300 dispensed in 30 days, minimum 20, nothing waiting.

- Average 10 a day, 10 days left, runs out about 11/01/2027
- Projected demand for 30 days: 300
- Suggested quantity: 300 + 20 − 100 = 220

Limits to tell the client: a simple average does not see seasons, new patients or a single large order. Most demand here is repeat prescriptions, so the end dates in the orders could give a better forecast later (open point B2).

## Stock states

The first row that fits wins (N).

| Code | Label | When |
| --- | --- | --- |
| `out_of_stock` | Out of stock | stock is 0 |
| `below_minimum` | Below minimum | stock is below the minimum |
| `reorder` | Time to reorder | stock is at or below the reorder level |
| `runs_out_soon` | Runs out soon | days left are at or below `lead_days` |
| `levels_not_set` | Levels not set | no reorder level |
| `in_stock` | In stock | otherwise |

The first four are the low-stock alert. An inactive medicine has no alert.

## Requirements

**List and details**

| ID | Requirement | Basis |
| --- | --- | --- |
| INV-01 | The list shows each medicine with its available stock and unit | B |
| INV-02 | It also shows state, days left and run-out date, and suggested quantity | B/N |
| INV-03 | Search by medicine name, filter by state, page by page | N |
| INV-04 | Medicines that need attention come first: the order of the states, then the fewest days left | N |
| INV-05 | The details show all fields of the brief, and the quantity that waiting orders need | B/N |
| INV-06 | Inactive medicines show only while they have stock | N |

**Changing stock**

| ID | Requirement | Basis |
| --- | --- | --- |
| INV-07 | Stock in adds a whole number of 1 or more, with an optional supplier reference and note | B/N |
| INV-08 | Stock out removes stock with a reason | B/N |
| INV-09 | Finish dispensing takes the quantities once, and each medicine gets a movement linked to its order | C/N |
| INV-10 | An adjustment saves the counted number with a reason. The difference is worked out by the server | B/N |
| INV-11 | An adjustment is refused if the stock moved since the person saw it | C |
| INV-12 | Stock never goes below 0 or above 1,000,000 | C |
| INV-13 | Sending the same form twice changes the stock once | N |
| INV-14 | Every change keeps the kind, amount, stock left, time, person, reason and note | B/N |
| INV-15 | Movements are never changed or deleted | N |
| INV-16 | Stock is not reserved by waiting orders | C, orders B17 |
| INV-17 | Stock never comes back automatically after a failed delivery | C, orders B2 |
| INV-18 | An adjustment that changes nothing is refused | N |

**Units**

| ID | Requirement | Basis |
| --- | --- | --- |
| INV-19 | Stock, levels and forecast use the unit of the medicine | B |
| INV-20 | The unit cannot change once the medicine has a movement, an order or a GP request | N |
| INV-21 | With a pack size, Stock in can be typed in packs, and is saved in the unit | decided 1 Jan 2027 |

**Batches** (decided on 1 January 2027; the brief has none)

| ID | Requirement | Basis |
| --- | --- | --- |
| INV-38 | Stock in needs a batch number and an expiry date. One batch number has one date | N |
| INV-39 | Dispensing proposes the batch that expires first. Staff can choose others, and the order keeps what was used | N |
| INV-40 | Expired stock is not available and cannot be dispensed. It shows as an alert until it is taken out. Batches that expire within 90 days are marked | N |
| INV-41 | Staff can correct a batch number or date. The history keeps the old one | N |

**Levels and alerts**

| ID | Requirement | Basis |
| --- | --- | --- |
| INV-22 | Staff set a minimum stock and a reorder level for each medicine | B |
| INV-23 | The reorder level is not below the minimum | N |
| INV-24 | Levels start empty, and can be emptied again | N |
| INV-25 | A low medicine shows an alert, in the order of the states above | B/N |
| INV-26 | The sidebar item shows how many medicines have an alert | N |
| INV-27 | The alert clears by itself when stock arrives | N |

**History and forecast**

| ID | Requirement | Basis |
| --- | --- | --- |
| INV-28 | History lists the movements, newest first, with filters for kind and date | B/N |
| INV-29 | Usage is shown per day or week | B/N |
| INV-30 | Average daily use | B/N |
| INV-31 | Run-out date | B/N |
| INV-32 | Projected demand | B/N |
| INV-33 | Suggested reorder quantity | B/N |
| INV-34 | Without enough history or usage, the forecast is empty and says why | N |
| INV-35 | The forecast is called an estimate everywhere | B |

**Access**

| ID | Requirement | Basis |
| --- | --- | --- |
| INV-36 | The server checks the permission on each endpoint. Riders are refused | C |
| INV-37 | No patient details in Inventory. The order code is a link only for people with `orders.view` | N |

## Messages

All proposed.

| Case | Text |
| --- | --- |
| Quantity missing or wrong | Enter a whole number, 1 or more. |
| Too much taken out | Only 10 tablets are in stock. |
| Stock above the limit | This number is too high. |
| Stock moved meanwhile | The stock changed to 390 in the meantime. Check your count and save again. |
| No reason | Select a reason. |
| Other without note | Write what happened. |
| Count is the same | The stock is already 390. |
| Reorder level too low | The reorder level cannot be below the minimum stock. |
| Unit change refused | The unit cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead. |
| Little history | Not enough history for a forecast. |
| No usage | Not used in the last 30 days. |
| Under Note | Do not write patient names here. |

## Acceptance tests

| Do this | Expect | INV |
| --- | --- | --- |
| Stock in 50 with 100 in stock | 150, and a movement +50 with 150 left | 07, 14 |
| Send that form twice with one `request_id` | 150, one movement | 13 |
| Stock out 11 with 10 in stock | Refused with the number, nothing saved | 08, 12 |
| Adjust from 420 to 400 | Movement −20 with the reason | 10 |
| Adjust after an order took 30 in the meantime | 409 `STOCK_CHANGED` with the number now | 11 |
| Finish an order of 30 tablets with 420 in stock | 390, movement `dispensed` −30 with the order | 09 |
| Finish it again | Refused, still one movement | 09 |
| Finish is refused because one medicine is short | No stock and no movement for any medicine | 09 |
| The migration with 420 in stock | 420 in a batch without a number, one `opening` movement | 14 |
| 30 needed, 20 expire in March, 20 next year, 5 expired | 20 from March and 10 from next year | 39, 40 |
| Staff chose a batch that somebody else used up | 409 `BATCH_CHANGED`, nothing taken | 39 |
| A batch on its expiry date, and the day after | Usable, then not | 40 |
| The same batch number with another date | Refused | 38 |
| Change tablets to packs with stock, or with only an order | Refused | 20 |
| Rename a medicine with stock | Allowed | 20 |
| Stock equal to the reorder level | Time to reorder | 25 |
| Stock equal to the minimum, reorder level higher | Time to reorder, not Below minimum | 25 |
| Stock in above the reorder level | The alert is gone | 27 |
| No levels, 100 in stock, no usage | Levels not set | 24, 25 |
| The worked example above | 10, 11/01/2027, 300, 220 | 30 to 33 |
| Same, and 500 written off as expired yesterday | Average still 10 | 30 |
| Same, and 40 dispensed today | Average still 10, days left from the new stock | 30, 31 |
| 300 dispensed on a single day of the 30 | Average 10, not 300 | 30 |
| 7 dispensed in 30 days, 10 in stock | 42 days left, from `floor(10 × 30 / 7)` | 31 |
| 13 full days of history | No forecast, with the reason | 34 |
| No usage in 30 days | No run-out date, no division by zero | 34 |
| Order finished at 00:30 UK time in July | Counts on that UK day, although UTC is the day before | 30 |
| History of a dispensed order, as any user | Order code, no patient name | 37 |
| Each endpoint as rider, and as dispatcher for changes | 403 | 36 |
| Two stock changes at the same time, on MySQL | Both counted, `stock_after` follows on | 12, 14 |
