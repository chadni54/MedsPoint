# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 31 December 2026; check them again before relying on them.

Decisions dated 31 December 2026 were taken while building the module, from the suggestions here. Two were chosen by the user (A2, B3). The client has not confirmed any of them.

## A. Project and code

Decisions shared with the `auth-module`, `patients-module` and `gp-requests-module` skills are recorded in their open-points.md. Check there first.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No SRS for orders | Only the wireframes | Ask the user if one exists or is coming. Until then, treat tables, endpoints and permissions as proposals | 31 Dec 2026: no SRS given. Built from the wireframes and this skill, so tables, endpoints and permissions are still proposals |
| A2 | Modules this one needs | Only a basic Authentication module | See "What can be built now" in SKILL.md | 31 Dec 2026: Patients, permissions, GP requests and a medicines list existed. **The user chose** one stock number for each medicine, set by Administrators on the Medicines page. Inventory extends it later |
| A3 | JSON names, error codes | snake_case, `ApiResponse` | Same choice as auth A7, A8, patients A4 and GP requests A3 | 31 Dec 2026: snake_case and `ApiResponse` with upper-case codes, as in the other modules |
| A4 | Database | MySQL in `.env.example`; tests use SQLite | Settle auth A2 first. The stock lock needs a real test on the chosen database: SQLite ignores `lockForUpdate` | 31 Dec 2026: MySQL. The stock lock was tested on MySQL 8.0 with separate processes |
| A5 | Time zone | App time zone is UTC | Work out "today" in Europe/London, as in GP requests A5 | 31 Dec 2026: `UkDate`, as in GP requests |

## B. Gaps and contradictions in the wireframes

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | Failed has no tab, but the five tab counts add up to All (64) | Count Failed in the In delivery tab, because the delivery is still open | 31 Dec 2026: as suggested |
| B2 | What is the order's status after the package is returned? Does the stock go back? | Ask with the Returns module. Keep Failed until then, and never put stock back automatically | 31 Dec 2026: not built, waits for the Returns module. Stock never goes back automatically. 1 Jan 2027: the wireframes arrived, still open. See `returns-module` B1 Built with that module: the order stays Failed until the delivery is rescheduled, then Packed. |
| B3 | Step 5 says packing attaches a barcode, but Pack order opens Create delivery request until Packages is drawn. Nothing then sets Packed | Ask before building. Suggested: Pack order only marks the order Packed for now, and the barcode comes with Packages | 31 Dec 2026: **The user chose** "Mark as Packed": Pack order only saves the status, time and person. The barcode comes with Packages. 1 Jan 2027: replaced. Packing now attaches a barcode, in `packages-module` |
| B4 | There is no way to cancel an order, such as one entered for the wrong patient. Its RXWeb reference also stays used | Ask the client. Until then, staff correct it with Edit order while it is received | 31 Dec 2026: not built, still open. Staff correct the order with Edit order while it is received |
| B5 | Which start date counts? 64 shows the end date and next reminder before delivery, from the typed start date. 65 shows "—" and "set after delivery", although the form requires a start date. On 69 the supply starts on the delivery day | Show the dates from the typed start date as planned. On delivery, if the delivery date is later, ask the Reminders module whether to move them. Settle this before building reminders, because a late delivery makes them wrong | 31 Dec 2026: the typed start date counts. Settle moving the dates before building Reminders. 1 Jan 2027: a late delivery does not move them. Counting from delivery waits for the Deliveries module |
| B6 | 69a shows "—" for the end date of a failed order | Show a dash while Failed. Keep the saved dates | 31 Dec 2026: as suggested |
| B7 | Can one GP request have more than one order? The GP may send the approved medicines as separate prescriptions | One order for each request, until answered | 31 Dec 2026: one order for each request, with a unique index |
| B8 | 62 says medicines that end "more than 7 days apart" get their own reminder. GP requests start a new group at exactly 7 days | One shared function, using the GP requests rule. If approved, the test for OR-25 changes: 7 days apart gives two reminders | 31 Dec 2026: not built, waits for the Reminders module. 1 Jan 2027: 7 days apart gives two reminders, with the function that GP requests uses |
| B9 | "Ordered by" offers Website, BeWell app and Pharmacy staff, but a GP request can also come from a reminder reply | Fill it from the GP request, and add Reminder reply | 31 Dec 2026: as suggested |
| B10 | Patients open point B3: "Phone" or "Pharmacy staff" | These wireframes always use "Pharmacy staff". Use it everywhere, and record it there when approved | 31 Dec 2026: "Pharmacy staff" everywhere. Also recorded in patients B3 |
| B11 | The order has its own prescription type. Does it change the patient's type, and can it differ? | The order keeps its own. Do not change the patient. On way 1, allow One-off and Repeat only | 31 Dec 2026: as suggested. The patient record does not change |
| B12 | The note for the pharmacy team is typed on the form but shown on no other screen | Show it in the Prescription card, also while dispensing | 31 Dec 2026: as suggested |
| B13 | The Prescription card and the patient's Orders tab show one "days of supply", but each medicine has its own | Show the number when all are the same, otherwise the range: "28 to 30 days of supply" | 31 Dec 2026: as suggested |
| B14 | The GP is required on 62a, but a patient's GP name is optional, and a surgery may have no GP saved | Fill from the patient. Allow the surgery alone when no GP is saved | 31 Dec 2026: as suggested. The surgery alone is accepted only when it has no active GP |
| B15 | 62b and 62 have no GP field | Leave it empty. For way 3 the GP request has it | 31 Dec 2026: as suggested |
| B16 | Medicines that differ from the approved request: may staff add one or change the quantity? RXWeb shows what the GP really prescribed | Allow a different quantity. Refuse a medicine that was not approved, and suggest a separate order | 31 Dec 2026: as suggested |
| B17 | 64 and 65 show the stock of the whole pharmacy. Orders waiting for the same medicine are not counted | Compare each order with the full stock, and check again at Finish (OR-40). Reserving stock is an Inventory decision | 31 Dec 2026: as suggested. Stock is not reserved |
| B18 | Edit order shows on 64 and 65 only | Editing ends when dispensing starts. A mistake found later is not covered: ask with B4 | 31 Dec 2026: as suggested. A mistake found later is still open, with B4 |
| B19 | Can another person continue or finish an order that someone else started? | Yes. Save who checked each medicine | 31 Dec 2026: as suggested. `checked_by` keeps who checked each medicine |
| B20 | Does each tick save at once, or only with "Save and continue later"? | Save each tick at once. The button then only goes back to the list | 31 Dec 2026: as suggested |
| B21 | Status on the All tab for a short order | Keep "Order received", and show View instead of Start dispensing | 31 Dec 2026: as suggested |
| B22 | The Status filter on All repeats the tabs | Build as drawn. It is the only way to list Failed alone | 31 Dec 2026: as drawn |
| B23 | The date filter starts on 30 days, so older orders that are not finished disappear from the work lists | Apply it only to Delivered orders, on every tab. Same idea as GP requests B5 | 31 Dec 2026: as suggested, on every tab |
| B24 | Page size: 8 rows on 60, 6 on 61, 25 in Patients | 25, as in Patients | 31 Dec 2026: 25 |
| B25 | The error for a used reference names another patient | Accept: staff with `orders.edit` can already see that order | 31 Dec 2026: accepted |
| B26 | Product name: Medspoint, MedPoint or MedsPoint | Same choice as auth A12 | 31 Dec 2026: "Medspoint" in the texts, as in the wireframes |

## C. Questions for the client

Not asked yet. Use the current answer until the client replies.

| # | Question | Use for now | Decision |
| --- | --- | --- | --- |
| C1 | What do staff do when stock is short? Screen 65 says this is not decided | The order waits | 31 Dec 2026: the order waits |
| C2 | Can part of an order be dispensed, and the rest owed to the patient? | No. All medicines or none | 31 Dec 2026: all medicines or none |
| C3 | Must a pharmacist approve the prescription, or a second person check the medicines, before packing? The wireframes let one staff member do everything. **Ask a pharmacist** | One check by any user with `orders.dispense`. Tell the user about this gap | 31 Dec 2026: one check by any user with `orders.dispense`. Still open: ask a pharmacist before real use |
| C4 | Do some medicines need extra steps, such as controlled drugs or fridge items? **Ask a pharmacist** | Nothing special is built | 31 Dec 2026: nothing special is built. Still open: ask a pharmacist |
| C5 | What can a dispatcher do here? | View and enter orders, not dispense, with a masked NHS number | 31 Dec 2026: as suggested |
| C6 | What must the label show, and is it printed by Medspoint or by RXWeb? **Ask a pharmacist** | Leave Print label out | 31 Dec 2026: Print label is left out. Still open |
| C7 | Can a patient collect the order from the pharmacy? Only delivery is drawn | Delivery only | 31 Dec 2026: delivery only |
| C8 | Should Medspoint record the batch number and expiry date of the medicine given? | Decide with Inventory | 31 Dec 2026: not recorded. Waits for Inventory |
| C9 | How long are orders kept? | No end date. Needs a data protection expert | 31 Dec 2026: no end date. Still open |
| C10 | Has the client signed off these wireframes? | Build as drawn | 31 Dec 2026: built as drawn |
