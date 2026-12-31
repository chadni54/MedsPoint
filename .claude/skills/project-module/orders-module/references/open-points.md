# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 31 December 2026; check them again before relying on them.

## A. Project and code

Decisions shared with the `auth-module`, `patients-module` and `gp-requests-module` skills are recorded in their open-points.md. Check there first.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No SRS for orders | Only the wireframes | Ask the user if one exists or is coming. Until then, treat tables, endpoints and permissions as proposals | |
| A2 | Modules this one needs | Only a basic Authentication module | See "What can be built now" in SKILL.md | |
| A3 | JSON names, error codes | snake_case, `ApiResponse` | Same choice as auth A7, A8, patients A4 and GP requests A3 | |
| A4 | Database | MySQL in `.env.example`; tests use SQLite | Settle auth A2 first. The stock lock needs a real test on the chosen database: SQLite ignores `lockForUpdate` | |
| A5 | Time zone | App time zone is UTC | Work out "today" in Europe/London, as in GP requests A5 | |

## B. Gaps and contradictions in the wireframes

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | Failed has no tab, but the five tab counts add up to All (64) | Count Failed in the In delivery tab, because the delivery is still open | |
| B2 | What is the order's status after the package is returned? Does the stock go back? | Ask with the Returns module. Keep Failed until then, and never put stock back automatically | |
| B3 | Step 5 says packing attaches a barcode, but Pack order opens Create delivery request until Packages is drawn. Nothing then sets Packed | Ask before building. Suggested: Pack order only marks the order Packed for now, and the barcode comes with Packages | |
| B4 | There is no way to cancel an order, such as one entered for the wrong patient. Its RXWeb reference also stays used | Ask the client. Until then, staff correct it with Edit order while it is received | |
| B5 | Which start date counts? 64 shows the end date and next reminder before delivery, from the typed start date. 65 shows "—" and "set after delivery", although the form requires a start date. On 69 the supply starts on the delivery day | Show the dates from the typed start date as planned. On delivery, if the delivery date is later, ask the Reminders module whether to move them. Settle this before building reminders, because a late delivery makes them wrong | |
| B6 | 69a shows "—" for the end date of a failed order | Show a dash while Failed. Keep the saved dates | |
| B7 | Can one GP request have more than one order? The GP may send the approved medicines as separate prescriptions | One order for each request, until answered | |
| B8 | 62 says medicines that end "more than 7 days apart" get their own reminder. GP requests start a new group at exactly 7 days | One shared function, using the GP requests rule. If approved, the test for OR-25 changes: 7 days apart gives two reminders | |
| B9 | "Ordered by" offers Website, BeWell app and Pharmacy staff, but a GP request can also come from a reminder reply | Fill it from the GP request, and add Reminder reply | |
| B10 | Patients open point B3: "Phone" or "Pharmacy staff" | These wireframes always use "Pharmacy staff". Use it everywhere, and record it there when approved | |
| B11 | The order has its own prescription type. Does it change the patient's type, and can it differ? | The order keeps its own. Do not change the patient. On way 1, allow One-off and Repeat only | |
| B12 | The note for the pharmacy team is typed on the form but shown on no other screen | Show it in the Prescription card, also while dispensing | |
| B13 | The Prescription card and the patient's Orders tab show one "days of supply", but each medicine has its own | Show the number when all are the same, otherwise the range: "28 to 30 days of supply" | |
| B14 | The GP is required on 62a, but a patient's GP name is optional, and a surgery may have no GP saved | Fill from the patient. Allow the surgery alone when no GP is saved | |
| B15 | 62b and 62 have no GP field | Leave it empty. For way 3 the GP request has it | |
| B16 | Medicines that differ from the approved request: may staff add one or change the quantity? RXWeb shows what the GP really prescribed | Allow a different quantity. Refuse a medicine that was not approved, and suggest a separate order | |
| B17 | 64 and 65 show the stock of the whole pharmacy. Orders waiting for the same medicine are not counted | Compare each order with the full stock, and check again at Finish (OR-40). Reserving stock is an Inventory decision | |
| B18 | Edit order shows on 64 and 65 only | Editing ends when dispensing starts. A mistake found later is not covered: ask with B4 | |
| B19 | Can another person continue or finish an order that someone else started? | Yes. Save who checked each medicine | |
| B20 | Does each tick save at once, or only with "Save and continue later"? | Save each tick at once. The button then only goes back to the list | |
| B21 | Status on the All tab for a short order | Keep "Order received", and show View instead of Start dispensing | |
| B22 | The Status filter on All repeats the tabs | Build as drawn. It is the only way to list Failed alone | |
| B23 | The date filter starts on 30 days, so older orders that are not finished disappear from the work lists | Apply it only to Delivered orders, on every tab. Same idea as GP requests B5 | |
| B24 | Page size: 8 rows on 60, 6 on 61, 25 in Patients | 25, as in Patients | |
| B25 | The error for a used reference names another patient | Accept: staff with `orders.edit` can already see that order | |
| B26 | Product name: Medspoint, MedPoint or MedsPoint | Same choice as auth A12 | |

## C. Questions for the client

Not asked yet. Use the current answer until the client replies.

| # | Question | Use for now | Decision |
| --- | --- | --- | --- |
| C1 | What do staff do when stock is short? Screen 65 says this is not decided | The order waits | |
| C2 | Can part of an order be dispensed, and the rest owed to the patient? | No. All medicines or none | |
| C3 | Must a pharmacist approve the prescription, or a second person check the medicines, before packing? The wireframes let one staff member do everything. **Ask a pharmacist** | One check by any user with `orders.dispense`. Tell the user about this gap | |
| C4 | Do some medicines need extra steps, such as controlled drugs or fridge items? **Ask a pharmacist** | Nothing special is built | |
| C5 | What can a dispatcher do here? | View and enter orders, not dispense, with a masked NHS number | |
| C6 | What must the label show, and is it printed by Medspoint or by RXWeb? **Ask a pharmacist** | Leave Print label out | |
| C7 | Can a patient collect the order from the pharmacy? Only delivery is drawn | Delivery only | |
| C8 | Should Medspoint record the batch number and expiry date of the medicine given? | Decide with Inventory | |
| C9 | How long are orders kept? | No end date. Needs a data protection expert | |
| C10 | Has the client signed off these wireframes? | Build as drawn | |
