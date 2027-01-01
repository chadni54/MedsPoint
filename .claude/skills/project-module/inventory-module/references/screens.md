# Screens

From "Medspoint - Medicines and inventory wireframes.pdf", F17 and screens 149 to 162. Names, numbers and dates are examples, but the sums are right and are used as tests. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The website follows these. "Built" at the end has the differences.

The sidebar has "Inventory" in the Pharmacy group, below Medicines. It stays marked on all screens here.

## F17 Flow

Enter stock (153), See what is due (156 to 158), Add the buffer (161), Low stock alert (150, 164), Order list (160), Restock (153): staff order outside Medspoint and enter the boxes when they arrive. Other cases: who needs it (159), details are missing (154), settings change (161, 162), nothing found (151).

Screen 164, the notification, is not in this PDF.

## Shared by 149, 150, 151, 156 to 158 and 160

- Heading "Inventory", text "What is in stock, what repeat patients need next, and what to order."
- Tabs: Stock levels (24), Low stock (5), Forecast (no number), Order list (5)
- Right: "Forecast settings" (outline) on Stock levels and Forecast, "View order list" (filled) on Low stock, nothing on Order list. 151 draws no button: keep "Forecast settings" there (N)
- Medicines are written as name and strength: "Atorvastatin 20 mg"
- The buffer in a column heading is the saved setting: "Safety buffer 20%"

## 149 Stock levels

Search "Search by medicine or product ID", then Status: All.

| Medicine | Current stock | Needed in 14 days | Safety buffer 20% | Total needed | Status | Last updated | Action |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Atorvastatin 20 mg | 120 boxes | 262 | 53 | 315 | Low stock | 22/12/2026 | View, Update |
| Amlodipine 5 mg | 90 boxes | 110 | 22 | 132 | Low stock | 22/12/2026 | View, Update |
| Omeprazole 20 mg | 60 boxes | 95 | 19 | 114 | Low stock | 22/12/2026 | View, Update |
| Levothyroxine 50 mcg | 45 boxes | 60 | 12 | 72 | Low stock | 22/12/2026 | View, Update |
| Lansoprazole 30 mg | 0 boxes | 35 | 7 | 42 | Low stock | 22/12/2026 | View, Update |
| Metformin 500 mg | 340 boxes | 180 | 36 | 216 | In stock | 22/12/2026 | View, Update |
| Ramipril 5 mg | 210 boxes | 120 | 24 | 144 | In stock | 22/12/2026 | View, Update |

Below: "7 of 24". "Low stock" has a maroon outline, "In stock" is light grey. 0 boxes is also "Low stock". Low medicines come first, then the largest total needed. "View" opens 152, "Update" opens 153 (both outline).

## 150 Low stock

The same table with only the low medicines, without search and filter. Maroon box above it: "5 medicines are low in stock", "Current stock is below 14 days of repeat demand plus the safety buffer. Order them in time."

## 151 No results

Box: "No medicines found", "Check the spelling, or clear the filters.", "Clear filters" (outline).

## 152 Medicine stock details

"← Inventory", heading "Atorvastatin 20 mg" with the badge, below "MD-3001 · tablets · pack of 28". Right: "View forecast" (outline), which opens 159, and "Update stock" (filled).

| Card | Lines |
| --- | --- |
| Stock now | Current stock: 120 boxes / Last updated: 22/12/2026 by Ella Brooks / Order 195 boxes to cover the next 14 days |
| Needed in the next 14 days | Repeat patients who are due: 262 boxes / Safety buffer 20%: 53 boxes / Total needed: 315 boxes |

**Stock changes**, newest first:

| Date | Change | Quantity | Stock after | Note | Staff |
| --- | --- | --- | --- | --- | --- |
| 22/12/2026 | Correction | − 5 | 120 boxes | Counted by hand | Ella Brooks |
| 21/12/2026 | Stock out | − 25 | 125 boxes | Used for orders | Ella Brooks |
| 15/12/2026 | Stock in | + 100 | 150 boxes | Delivery from the wholesaler | Tom Reeves |

## 153 Update stock

"← Atorvastatin 20 mg", heading "Update stock", text "Current stock: 120 boxes. Staff enter every change by hand." A page with one card, not a dialog.

| Row | Fields |
| --- | --- |
| 1 | Change * radios: Stock in, "Boxes arrived"; Stock out, "Boxes used or removed"; Correction, "The counted number is different" |
| 2 | Number of boxes *, Date * (today) |
| 3 | Note, over the full width |
| 4 | "New stock: 320 boxes" at the left, worked out while typing. Right: "Cancel" (outline), "Save stock" (filled) |

"Enter stock" on 160 opens it too, with Stock in chosen.

The wireframes have no fields for the batch number, expiry date and reason. See "Built" (D2).

## 154 Missing details

Maroon box above the card: "The stock is not updated", "Complete the marked fields." The number has a maroon border, the placeholder "Enter a number" and below "Enter 1 or more." "New stock" is hidden while the number is wrong.

## 155 Stock updated

152 with the new numbers and a blue box: "Stock of Atorvastatin 20 mg is updated to 320 boxes", "It is no longer low in stock." The badge is "In stock", and the third line of the card Stock now is "Enough for the next 14 days".

Show the second line of the blue box only if the medicine was low before and is not now (N).

## 156, 157 and 158 Forecast

Buttons "Next 7 days", "Next 15 days", "Next 30 days": the chosen one is filled. Text beside them: "Counted from the next due date of every active repeat patient."

Current stock is 120, 90, 60, 45, 0, 340 and 210 boxes, as on 149. Each row has "View" (outline), which opens 159 for the same days.

| Medicine | 7 days: due, buffer, total, to order | 15 days | 30 days |
| --- | --- | --- | --- |
| Atorvastatin 20 mg | 150, 30, 180, 60 boxes | 280, 56, 336, 216 boxes | 560, 112, 672, 552 boxes |
| Amlodipine 5 mg | 58, 12, 70, None | 118, 24, 142, 52 boxes | 235, 47, 282, 192 boxes |
| Omeprazole 20 mg | 50, 10, 60, None | 102, 21, 123, 63 boxes | 204, 41, 245, 185 boxes |
| Levothyroxine 50 mcg | 31, 7, 38, None | 64, 13, 77, 32 boxes | 128, 26, 154, 109 boxes |
| Lansoprazole 30 mg | 18, 4, 22, 22 boxes | 37, 8, 45, 45 boxes | 75, 15, 90, 90 boxes |
| Metformin 500 mg | 95, 19, 114, None | 193, 39, 232, None | 385, 77, 462, 122 boxes |
| Ramipril 5 mg | 64, 13, 77, None | 129, 26, 155, None | 257, 52, 309, 99 boxes |

Columns as drawn: Medicine, Patients due, Boxes needed, Safety buffer 20%, Total needed, Current stock, To order, Action. In the examples each patient needs one box, so Patients due and Boxes needed are the same number.

## 159 Patients due

"← Forecast", heading "Atorvastatin 20 mg", text "Repeat patients who need this medicine in the next 7 days". Card "Next 7 days": "150 patients · 150 boxes needed + 30 safety buffer = 180 · Current stock 120 · To order 60".

| Patient ID | Patient | Medicine | Boxes | Next due date | Action |
| --- | --- | --- | --- | --- | --- |
| PT-1001 | Amina Rahman | Atorvastatin 20 mg | 1 | 24/12/2026 | View patient |
| PT-1004 | Daniel Owusu | Atorvastatin 20 mg | 1 | 26/12/2026 | View patient |
| PT-1003 | Priya Shah | Atorvastatin 20 mg | 1 | 27/12/2026 | View patient |
| PT-1025 | Martin Reid | Atorvastatin 20 mg | 1 | 29/12/2026 | View patient |

Earliest date first. Below: "4 of 150". Today is 22/12/2026, so the last of the 7 days is 29/12/2026.

## 160 Order list

Text "Medicines to order for the next 14 days. Staff order from the wholesaler outside Medspoint, then enter the stock here."

| Medicine | Pack size | Current stock | Needed with buffer | To order | Action |
| --- | --- | --- | --- | --- | --- |
| Atorvastatin 20 mg | 28 | 120 boxes | 315 boxes | 195 boxes | Enter stock |
| Amlodipine 5 mg | 28 | 90 boxes | 132 boxes | 42 boxes | Enter stock |
| Omeprazole 20 mg | 28 | 60 boxes | 114 boxes | 54 boxes | Enter stock |
| Levothyroxine 50 mcg | 28 | 45 boxes | 72 boxes | 27 boxes | Enter stock |
| Lansoprazole 30 mg | 28 | 0 boxes | 42 boxes | 42 boxes | Enter stock |

## 161 Forecast settings

"← Inventory", heading "Forecast settings", text "Used for the forecast, the order list and the low stock alert." One card:

- Safety buffer * (select, "20%"), hint "From 15% to 20%, for new patients and urgent prescriptions."
- Low stock alert looks ahead: "14 days", grey, cannot be changed
- "When staff get an alert": "Current stock is less than the repeat demand of the next 14 days plus the safety buffer."
- Right: "Cancel" (outline), "Save settings" (filled)

## 162 Saved

The same page with a blue box: "Forecast settings are saved", "The forecast and the alerts now use a safety buffer of 20%."

## Not drawn

- Batches, expiry dates, expired stock and the choice of a batch (D2)
- A medicine without a pack size, or with part of a box left (D1)
- Correction: the label "Counted boxes", because staff type the number they counted (N, D5)
- No low medicines: no maroon box, but "No medicines are low in stock." The order list: "Nothing to order for the next 14 days." (N)
- No patients due: 0 in every column, To order "None"
- One medicine or box: "1 medicine is low in stock", "1 box"
- More rows than one page, a user who may only look, somebody else changed the stock meanwhile, loading and server errors: as on the built pages

## Built

- **`InventoryListPage.vue`:** the four tabs. The tab and days are in the address, so the back button returns to them. The status filter also has No pack size, No stock, Expired stock and Expiring soon. Products that share a name and strength show the product and pack size below it
- **`InventoryMedicinePage.vue`:** as 152, with a box for expired stock, the batches, and filters for the stock changes
- **`UpdateStockPage.vue` and `UpdateStockForm.vue`:** as 153, with loose units beside the boxes, batch number and expiry date for Stock in, and batch and reason for the others. The text is "Dispensed orders are taken out automatically." (D3). The `request_id` stays the same when saving is tried again. On `STOCK_CHANGED` the form stays open with the new number
- **`PatientsDuePage.vue`:** as 159, with "Overdue" beside dates that have passed. From the details it shows 14 days
- **`ForecastSettingsPage.vue`:** as 161, for `inventory.adjust`
- **`BatchDialog.vue`:** corrects a batch number or date
- **Order page:** while checking, "Take from" shows the batches, with Change when there is a choice. After dispensing, "Batch" shows what was used. A batch that expires before the supply ends has a warning. "View in Inventory" opens the first medicine that is short
- **Sidebar:** the number of low medicines. Not in the wireframes (D10)

Status uses text and an icon, not only colour.
