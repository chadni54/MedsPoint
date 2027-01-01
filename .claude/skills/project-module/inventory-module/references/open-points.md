# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027; check them again before relying on them.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md. Check there first: snake_case JSON, upper-case error codes, MySQL with SQLite in tests, and UK dates are decided.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No SRS and no wireframes | Only a brief with fields | Ask the user if they exist or are coming. Until then, all IDs, tables and screens are proposals | 1 Jan 2027: none given. Built from the brief and this skill |
| A2 | Where `StockService` belongs | In Medicines, used by Orders | Move it to Inventory. Keep the number in `medicines` | 1 Jan 2027: moved. The number is now the sum of the batches |
| A3 | `PUT /medicines/{medicine}/stock` | Changes stock without history | Remove it. Nothing but the Medicines page uses it | 1 Jan 2027: removed |
| A4 | Past usage | In dispensed orders | Copy it into the history with the migration | 1 Jan 2027: copied |

## B. Gaps in the brief

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | The brief counts packs. Orders count tablets, and a medicine has no pack size. **Settle this before stock in is built** | Keep stock in the unit of the medicine. Add an optional pack size, so that staff can type "5 packs of 28" and Medspoint saves 140 tablets | 1 Jan 2027: **the user chose** the unit of the medicine with an optional pack size |
| B2 | The forecasting rules. The brief leaves them to the discovery phase | Build the simple average in requirements.md, with its numbers in config. Ask the client for: days to look back, days until a supplier delivers, days an order must cover. Later, compare it with a forecast from the end dates of repeat orders | 1 Jan 2027: built as suggested. **The client has not approved the rules** |
| B3 | Batch number and expiry date are not in the brief, but `docs/modules/Medicines.md` and orders C8 expect them here | Ask the client and the pharmacist. Adding them later changes stock from one number to one for each batch, so ask before building. Leave them out if nobody answers | 1 Jan 2027: **the user chose** batches with expiry dates |
| B4 | Minimum stock and reorder level: what is the difference in practice? | Reorder level: time to order. Minimum: safety stock that should never be used up, a stronger warning | 1 Jan 2027: as suggested |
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
| C3 | Who gets a low-stock alert, and how: on the page, or by email too? | On the page and in the sidebar only | |
| C4 | Is a supplier order made in Medspoint? | No. The suggestion is only a number. Stock on its way is not subtracted, so staff check it themselves | |
| C5 | Does one medicine come from several suppliers or brands that are counted apart? | No, one number for each medicine | 1 Jan 2027: each product (brand) is now a medicine with its own stock. See medicines C2 |
| C6 | Do controlled drugs need their own register? | Ask the pharmacist. Do not present the stock history as a legal register | |
| C7 | What happens to stock after a failed delivery or a return? | Nothing automatic. Settle it with the Returns module | Open. See `returns-module` C1 |
