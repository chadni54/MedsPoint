# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027; check them again before relying on them.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md. Check there first: snake_case JSON, upper-case error codes, MySQL with SQLite in tests, and UK dates are decided.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No SRS and no wireframes | Only a brief with fields | Ask the user if they exist or are coming. Until then, all IDs, tables and screens are proposals | 1 Jan 2027: built from the brief and this skill. Later that day the wireframes came (F17, 149 to 162). They win: see D. There is still no SRS |
| A2 | Where `StockService` belongs | In Medicines, used by Orders | Move it to Inventory. Keep the number in `medicines` | 1 Jan 2027: moved. The number is now the sum of the batches |
| A3 | `PUT /medicines/{medicine}/stock` | Changes stock without history | Remove it. Nothing but the Medicines page uses it | 1 Jan 2027: removed |
| A4 | Past usage | In dispensed orders | Copy it into the history with the migration | 1 Jan 2027: copied |

## B. Gaps in the brief

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | The brief counts packs. Orders count tablets, and a medicine has no pack size. **Settle this before stock in is built** | Keep stock in the unit of the medicine. Add an optional pack size, so that staff can type "5 packs of 28" and Medspoint saves 140 tablets | 1 Jan 2027: **the user chose** the unit of the medicine with an optional pack size. **The wireframes show boxes: see D1** |
| B2 | The forecasting rules. The brief leaves them to the discovery phase | Build the simple average in requirements.md, with its numbers in config. Ask the client for: days to look back, days until a supplier delivers, days an order must cover. Later, compare it with a forecast from the end dates of repeat orders | 1 Jan 2027: built as suggested. **The wireframes have other rules, from due dates: see D4** |
| B3 | Batch number and expiry date are not in the brief, but `docs/modules/Medicines.md` and orders C8 expect them here | Ask the client and the pharmacist. Adding them later changes stock from one number to one for each batch, so ask before building. Leave them out if nobody answers | 1 Jan 2027: **the user chose** batches with expiry dates. **The wireframes have none: see D2** |
| B4 | Minimum stock and reorder level: what is the difference in practice? | Reorder level: time to order. Minimum: safety stock that should never be used up, a stronger warning | 1 Jan 2027: as suggested. **The wireframes have neither: see D6** |
| B5 | Does "available" mean on the shelf, or without what waiting orders need? | On the shelf, as decided in orders B17. Show the need of waiting orders beside it | 1 Jan 2027: as suggested, without expired batches |
| B6 | Does expired or damaged stock count as usage? | No. It is in the history but not in the average | 1 Jan 2027: as suggested |
| B7 | Should Medspoint suggest levels? | Not now. Staff type them. Later: average × lead days + minimum | 1 Jan 2027: staff type them |
| B8 | A batch may expire before the patient has used it up. May it be given? | Warn on the order page, and let staff decide. Ask the pharmacist | 1 Jan 2027: a warning only |
| B9 | Which goes first: old stock without a date, or the batch that expires first? | The old stock, because it came earlier | 1 Jan 2027: as suggested |
| B10 | Batches that staff chose are saved at Finish. "Save and continue later" forgets them, and the proposal is shown again | Ask whether this happens in practice before saving them earlier | 1 Jan 2027: not saved earlier |
| B11 | The forecast uses all usable stock, also batches that will expire before they can be used | Accept it. "Expiring soon" shows them | 1 Jan 2027: as suggested |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Who may add stock, and who may correct it? Today only Administrators can | Administrators and pharmacy staff do both. Dispatchers only look | |
| C2 | Must a second person approve a large correction? | No | |
| C3 | Who gets a low-stock alert, and how: on the page, or by email too? | On the page and in the sidebar only | F17: "Staff get a notification", screen 164. That screen is not in the PDF. Ask for it, and build it with Notifications |
| C4 | Is a supplier order made in Medspoint? | No. The suggestion is only a number. Stock on its way is not subtracted, so staff check it themselves | 1 Jan 2027: 160 says the same: "Staff order from the wholesaler outside Medspoint" |
| C5 | Does one medicine come from several suppliers or brands that are counted apart? | No, one number for each medicine | 1 Jan 2027: each product (brand) is now a medicine with its own stock. See medicines C2 |
| C6 | Do controlled drugs need their own register? | Ask the pharmacist. Do not present the stock history as a legal register | |
| C7 | What happens to stock after a failed delivery or a return? | Nothing automatic. Settle it with the Returns module | Open. See `returns-module` C1 |

## D. Wireframes against what is built

Found on 1 January 2027, when the wireframes came after the module was built. The user agreed with all suggestions, and they are built. "Built" in these rows means before that.

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| D1 | The wireframes count boxes. Orders count tablets: screens 66 and 68 take 30 tablets from 420. With a pack of 28, 30 tablets are 1 box and 2 tablets | Keep the stock in the unit, and show it in boxes: stock ÷ pack size, rounded down, with the rest beside it, "119 boxes + 26 tablets". Compare and order with the whole boxes. For a patient, round up. Without a pack size, show the unit and no demand, and ask staff to add the pack size. Ask the pharmacist whether packs are split at all | 1 Jan 2027: as suggested. **Ask the pharmacist whether packs are split** |
| D2 | No batch number, expiry date or reason on 153, and no expired stock anywhere. They are built, and the user chose batches | Keep them, because expired medicine must not be given out. Add Batch number and Expiry date to 153 for Stock in, and a choice of batch for Stock out and Correction. Keep the reason, and the box for expired stock on 152. Current stock is without expired batches. If the client wants it as drawn, Medspoint cannot warn about expiry: say so | 1 Jan 2027: as suggested |
| D3 | 153 says "Staff enter every change by hand", and 152 shows "Stock out, 25, Used for orders". But Finish dispensing takes the stock by itself (orders 68: 420 becomes 390). Doing both counts every box twice | Keep Finish dispensing. Show its rows as "Stock out" with the note "Used for orders" and the order code. Change the text of 153 to "Dispensed orders are taken out automatically." Ask the client | 1 Jan 2027: as suggested. **Ask the client** |
| D4 | The demand is "counted from the next due date of every active repeat patient". Which date is that, and who counts? Nothing stores it | As in requirements.md: the end date of the newest dispensed supply, Repeat and eRD orders, active patients, and overdue patients up to 14 days late. Replace the average of the last 30 days by it. Medspoint knows only patients with an order here, so the demand is too low at first: tell the client | 1 Jan 2027: as suggested. **Tell the client that the demand is too low at first** |
| D5 | For a Correction, is the number the counted stock or the difference? 152 shows "− 5", 153 says "The counted number is different", and 154 "Enter 1 or more" | The counted number, as built: nobody has to do the sum, and two corrections at once can be refused. Label "Counted boxes", 0 allowed | 1 Jan 2027: as suggested |
| D6 | Minimum stock, reorder level, runs out on, average use, the Dispensed chart, and the tabs Expiring soon and Expired are built but not drawn | Leave out levels, average and chart, because two rules for "low" would confuse staff. Keep the expiry information (D2). Hide them first, and drop the columns later in their own migration | 1 Jan 2027: as suggested. The columns `minimum_stock` and `reorder_level` still exist, unused |
| D7 | Staff choose a date on 153. A change typed in later does not fit between the stock numbers of earlier rows | Save the date, and keep "Stock after" in the order of typing. Not in the future, and ask how far back is allowed. Suggested: 30 days | 1 Jan 2027: as suggested, 30 days |
| D8 | The forecast has 7, 15 and 30 days, and the alert 14. Low stock on 149 and "To order" on 157 are different numbers for one medicine: 195 and 216 boxes | As drawn. The order list says "for the next 14 days" | 1 Jan 2027: as suggested |
| D9 | In 30 days, a patient with 28 days of supply can be due twice. 158 counts patients and boxes the same | Count once, as drawn. Tell the client that the 30 days can be too low | 1 Jan 2027: as suggested. **Tell the client** |
| D10 | The number beside Inventory in the sidebar is built, but not drawn | Keep it, with the number of low medicines | 1 Jan 2027: as suggested |
