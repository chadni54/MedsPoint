# Requirements

From the wireframes of 1 January 2027 (F17, screens 149 to 162), and the older brief "Module 06: Medicine Inventory" of the same day. The INV IDs were made for this skill. INV-42 and later came with the wireframes.

Basis: **W** in the wireframes. **B** in the brief. **C** already true in the code or decided in another module's skill. **N** proposed here and needs approval. **B/N** the field is in the brief, but its rule is not.

State: **built**, or **replaced** (it was built from the brief, and the wireframes have another rule. The code is gone).

## Contents

- Fields of the brief
- Permissions
- Kinds of movement
- Demand, buffer and low stock: the rules of the wireframes
- Requirements
- Messages
- Acceptance tests

## Fields of the brief

| Field in the brief | Built as |
| --- | --- |
| Available Stock | Current stock, in boxes: the sum of the batches that have not expired |
| Stock Unit | `medicines.unit`, shown as boxes |
| Minimum Stock, Reorder Level | left out. 14 days of demand plus the buffer take their place |
| Stock In, Stock Out, Stock Adjustment | Stock in, Stock out, Correction |
| Historical Usage, Average Consumption, Estimated Depletion Date | left out |
| Projected Demand | Boxes needed, from due dates |
| Suggested Reorder Quantity | To order |
| Low-stock Alert | Low stock |

## Permissions

Built, but not approved by the client (open point C1). The wireframes show pharmacy staff doing everything here.

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `inventory.view` | List, details, history | yes | yes | yes | never |
| `inventory.edit` | Stock in and stock out | yes | yes | no | never |
| `inventory.adjust` | Corrections, forecast settings (N) | yes | yes | no | never |

Screen 159 names patients, so it needs `patients.view` as well as `inventory.view` (N).

## Kinds of movement

| Code (N) | Label | Change | Made by |
| --- | --- | --- | --- |
| `opening` | Opening stock | sets the start | the migration |
| `stock_in` | Stock in | + | staff |
| `dispensed` | Stock out, note "Used for orders" and the order code | − | Finish dispensing |
| `stock_out` | Stock out | − | staff, with a reason |
| `adjustment` | Correction | + or − | staff, with a reason |
| `batch_corrected` | Batch corrected | 0 | staff, for another number or date |

Reasons (N). The wireframes have only a free note (D2):

- Stock out: `expired`, `damaged`, `returned_to_supplier`, `other`
- Adjustment: `count`, `entry_mistake`, `other`
- `other` needs a note.

## Demand, buffer and low stock

The rules of the wireframes, in `StockDemand`. All results are whole boxes.

| Value | Rule | Basis |
| --- | --- | --- |
| Patients due | active repeat patients whose next due date is from today to today + days, both included | W; limits from 159 |
| Boxes needed | the boxes of these patients, added up | W |
| Safety buffer | boxes needed × buffer %, **rounded up** | W: 262 gives 53, 31 gives 7 |
| Total needed | boxes needed + safety buffer | W |
| To order | total needed − current stock, but at least 0. 0 is shown as "None" | W |
| Low stock | current stock is **less than** total needed for 14 days. Equal is In stock | W, 161 |

- Days: 14 for Stock levels, Low stock, details, Order list and the alert. 7, 15 or 30 on the Forecast tab only. So the Forecast tab never shows the numbers of the Order list.
- Work out the buffer with whole numbers: `intdiv(boxes × percent + 99, 100)`. Normal rounding gives 52 for 262, and the wireframes have 53.
- The buffer is one setting for the pharmacy, a whole number from 15 to 20 (the steps are N), 20 at first.

**Next due date (N, D4).** Nothing stores it. `OrderRepository::dueSupplies()` finds it:

- Look at the newest **dispensed** supply for each patient and `medicine_key`. Its `ends_on` is the next due date, as in Reminders and GP requests. The demand belongs to the `medicine_id` of that supply.
- Use the dispensed one, not the newest order. A new order that still waits has a later end date, so the demand would disappear while its boxes are still on the shelf.
- Count it only if the order is Repeat or eRD, and the patient is active. A linked patient record counts as its main record.
- A failed delivery counts as dispensed, because its boxes have left the shelf.
- `OrderLookup::currentRepeats()` does not fit: it leaves out eRD, orders without a reminder and supplies that have ended.
- Patients who are overdue count too, up to 14 days late (N).

**Boxes of one patient (N, D1):** the quantity of that supply divided by the pack size, rounded up. Each patient counts once, also when two supplies fall within 30 days.

**Status:** Low stock by the rule above. Otherwise No pack size, No stock (an empty shelf without demand, N) or In stock. An inactive medicine is never low.

## Requirements

**List and details**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-01 | The list shows each medicine with its available stock and unit | B | built |
| INV-02 | It also shows state, days left and run-out date, and suggested quantity | B/N | replaced |
| INV-03 | Search by medicine name, filter by state, page by page | N | built |
| INV-04 | Medicines that need attention come first: the order of the states, then the fewest days left | N | built |
| INV-05 | The details show all fields of the brief, and the quantity that waiting orders need | B/N | built |
| INV-06 | Inactive medicines show only while they have stock | N | built |

**Changing stock**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-07 | Stock in adds a whole number of 1 or more, with an optional supplier reference and note | B/N | built |
| INV-08 | Stock out removes stock with a reason | B/N | built |
| INV-09 | Finish dispensing takes the quantities once, and each medicine gets a movement linked to its order | C/N | built |
| INV-10 | An adjustment saves the counted number with a reason. The difference is worked out by the server | B/N | built |
| INV-11 | An adjustment is refused if the stock moved since the person saw it | C | built |
| INV-12 | Stock never goes below 0 or above 1,000,000 | C | built |
| INV-13 | Sending the same form twice changes the stock once | N | built |
| INV-14 | Every change keeps the kind, amount, stock left, time, person, reason and note | B/N | built |
| INV-15 | Movements are never changed or deleted | N | built |
| INV-16 | Stock is not reserved by waiting orders | C, orders B17 | built |
| INV-17 | Stock never comes back automatically after a failed delivery | C, orders B2 | built |
| INV-18 | An adjustment that changes nothing is refused | N | built |

**Units**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-19 | Stock is saved in the unit of the medicine | B | built |
| INV-20 | The unit cannot change once the medicine has a movement, an order or a GP request | N | built |
| INV-21 | With a pack size, Stock in can be typed in packs, and is saved in the unit | decided 1 Jan 2027 | replaced |

**Batches** (decided on 1 January 2027; the brief has none)

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-38 | Stock in needs a batch number and an expiry date. One batch number has one date | N | built |
| INV-39 | Dispensing proposes the batch that expires first. Staff can choose others, and the order keeps what was used | N | built |
| INV-40 | Expired stock is not available and cannot be dispensed. It shows as an alert until it is taken out. Batches that expire within 90 days are marked | N | built |
| INV-41 | Staff can correct a batch number or date. The history keeps the old one | N | built |

**Levels and alerts**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-22 | Staff set a minimum stock and a reorder level for each medicine | B | replaced |
| INV-23 | The reorder level is not below the minimum | N | replaced |
| INV-24 | Levels start empty, and can be emptied again | N | replaced |
| INV-25 | A low medicine shows an alert, in the order of the states above | B/N | built |
| INV-26 | The sidebar item shows how many medicines have an alert | N | built |
| INV-27 | The alert clears by itself when stock arrives | N | built |

**History and forecast**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-28 | History lists the movements, newest first, with filters for kind and date | B/N | built |
| INV-29 | Usage is shown per day or week | B/N | replaced |
| INV-30 | Average daily use | B/N | replaced |
| INV-31 | Run-out date | B/N | replaced |
| INV-32 | Projected demand | B/N | replaced |
| INV-33 | Suggested reorder quantity | B/N | replaced |
| INV-34 | Without enough history or usage, the forecast is empty and says why | N | replaced |
| INV-35 | The forecast is called an estimate everywhere | B | replaced |

**From the wireframes**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-42 | Tabs Stock levels, Low stock, Forecast and Order list, with their numbers. Search and filter change the table, not the tab numbers (N) | W | built |
| INV-43 | Stock is shown and typed in boxes | W, D1 | built |
| INV-44 | Each medicine shows current stock, needed in 14 days, safety buffer, total needed, status and last updated | W | built |
| INV-45 | Status is Low stock or In stock, by the rule above, or No pack size or No stock (N). Filter by it | W | built |
| INV-46 | Search also finds the product ID | W | built |
| INV-47 | Low medicines come first, then the largest total needed | W, as drawn | built |
| INV-48 | Forecast for 7, 15 or 30 days | W | built |
| INV-49 | The patients behind one forecast number, earliest due date first, page by page, with a link to the patient | W | built |
| INV-50 | The order list shows each low medicine with the boxes to order. Nothing is sent from Medspoint | W | built |
| INV-51 | One page to update the stock: Stock in, Stock out or Correction, number, date and note | W | built |
| INV-52 | It shows the new stock before saving | W | built |
| INV-53 | Staff choose the date of the change. Not in the future (N). When it was typed in is saved too (N) | W/N | built |
| INV-54 | After saving, the details confirm the new number, and say if the medicine is no longer low | W | built |
| INV-55 | Staff set the safety buffer from 15% to 20%. Every number uses it at once. The 14 days are fixed | W | built |
| INV-56 | The details show who changed the stock last, and when | W | built |
| INV-57 | Staff get a notification when a medicine becomes low. Once, and again only after it was in stock (N) | W, screen 164 | new, needs Notifications |

**Access**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| INV-36 | The server checks the permission on each endpoint. Riders are refused | C | built |
| INV-37 | No patient details in the stock changes, the lists and the alerts. Only screen 159 names patients. The order code is a link only for people with `orders.view` | N | built |

## Messages

From the wireframes:

| Case | Text |
| --- | --- |
| Number missing or wrong | The stock is not updated / Complete the marked fields. Under the field: Enter 1 or more. |
| Low stock tab | 5 medicines are low in stock / Current stock is below 14 days of repeat demand plus the safety buffer. Order them in time. |
| Saved | Stock of Atorvastatin 20 mg is updated to 320 boxes / It is no longer low in stock. |
| Details, low and not low | Order 195 boxes to cover the next 14 days. Enough for the next 14 days |
| Nothing found | No medicines found / Check the spelling, or clear the filters. |
| Settings saved | Forecast settings are saved / The forecast and the alerts now use a safety buffer of 20%. |

Proposed (N), and built:

| Case | Text |
| --- | --- |
| Date in the future | Select today or an earlier date. |
| Date too long ago | Select a date in the last 30 days. |
| Counted number missing, for a Correction | Enter 0 or more. |
| Buffer outside the limits | Select a safety buffer from 15% to 20%. |
| Too much taken out | Only 10 tablets are in stock. |
| Stock above the limit | This number is too high. |
| Stock moved meanwhile | The stock changed to 390 in the meantime. Check your count and save again. |
| No reason | Select a reason. |
| Other without note | Write what happened. |
| Count is the same | The stock is already 390. |
| Unit change refused | The unit cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead. |
| Under Note | Do not write patient names here. |

## Acceptance tests

For the wireframes. Today is 22/12/2026 and the buffer is 20%, unless it says otherwise. Use all rows of the table of screens 156 to 158 in screens.md as a data set for the unit test of the sums.

| Do this | Expect | INV |
| --- | --- | --- |
| 262 boxes needed, 120 in stock | Buffer 53, total 315, to order 195, Low stock | 44, 45, 50 |
| 110 boxes needed | Buffer 22, not 23 | 44 |
| 50 needed, 60 in stock | Total 60, to order None, In stock | 45 |
| Buffer 15% with 262 needed | Buffer 40, total 302 | 55 |
| Set the buffer to 14, 21 or 17.5 | Refused | 55 |
| Patients due on 21, 22, 29 and 30/12/2026, next 7 days | 22 and 29 count, 30 does not. 21 counts as overdue | 48, 49 |
| A patient's supply ends on 24/12, and the next order is entered but not dispensed | Still due | 48 |
| The same order is dispensed | Not due until the new end date | 48 |
| One-off order, inactive patient | Not counted | 48 |
| A linked record and its main record with the same medicine | One patient | 48 |
| Two patients with 28 tablets and one with 56, pack of 28 | 3 patients, 4 boxes | 48 |
| The rows of 159 added up | The same as Boxes needed | 49 |
| 159 as a user without `patients.view` | 403. The forecast itself works | 49 |
| Stock in 200 with 120 in stock | 320 boxes, "no longer low", and it leaves the Low stock tab and the order list | 51, 54 |
| Stock in for a medicine that was not low | Saved, without "no longer low" | 54 |
| Correction to 120 with 125 in stock | − 5, 120 after | 10, 51 |
| Date of last Friday | Shown with that date. The stock after follows the order of entry | 53 |
| Date of tomorrow | Refused | 53 |

For changing stock:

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
| Order finished at 00:30 UK time in July | The movement has that UK day, although UTC is the day before | 53 |
| History of a dispensed order, as any user | Order code, no patient name | 37 |
| Each endpoint as rider, and as dispatcher for changes | 403 | 36 |
| Two stock changes at the same time, on MySQL | Both counted, `stock_after` follows on | 12, 14 |
