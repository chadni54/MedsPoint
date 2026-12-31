# Screens

From the wireframe file "Medspoint - Orders wireframes". They are grey wireframes: follow their layout and words, and take colours from the frontend theme. The sidebar, top bar, message styles and date formats are in the `patients-module` skill, under "Shared layout". "Orders" is the active sidebar item on every screen here.

Names, NHS numbers, IDs and references in the wireframes are samples. Do not put them in the code.

## Flow (F3)

F3 is a map for the team, not a screen to build.

| Step | Screens |
| --- | --- |
| 1. In RXWeb | 60 |
| 2. Enter order | 62a, 62b, 62 |
| 3. Order saved | 64, 61 |
| 4. Dispensing | 66 |
| 5. Packing | 68 |
| 6. Delivery | 33, 35 (Deliveries) |
| 7. Delivered | 69 |

Other cases: eRD batch 62c, missing or wrong details 63, not enough stock 61 and 65, a medicine not checked 67, delivery failed 69a, nothing found 70. Way 3 starts on 44a (GP requests).

## 60 List, All

- Heading "Orders", text "Prescriptions entered from RXWeb, from received to delivered." Right: "+ Enter order" (filled)
- Tabs: All, To dispense, Dispensing, Packed, In delivery, Delivered, each with its count: "Packed (4)"
- Search box "Search by order ID, RXWeb ref, patient or medicine", then "Status: All", "How it came: All", "Date: Last 30 days"
- Columns: Order ID (underlined link), Patient, RXWeb ref, Medicines ("Metformin 500 mg, +2 more"), How it came, Entered on, Status, Action
- Below: "Showing 1–8 of 64", Previous and Next

| Status | Label style | Action |
| --- | --- | --- |
| Order received | grey | Start dispensing (filled) |
| Dispensing | grey | Continue (outline) |
| Packed | grey | View (outline) |
| Out for delivery | dark grey | View (outline) |
| Delivered | black, tick | View (outline) |
| Failed | maroon outline, warning icon | View (outline) |

The rows skip ORD-1249, the short order from 61. That is a drawing shortcut.

## 61 To dispense

As 60, without the Status filter, and with Stock in place of Status: "In stock" (grey) or "Not enough stock" (maroon outline, warning icon). Action: Start dispensing (filled), or View when stock is short. Below: "Showing 1–6 of 11. Oldest orders first."

The Dispensing, Packed, In delivery and Delivered tabs are not drawn. Use the columns of 60.

## 70 No results

The heading, tabs with counts, search and filters stay. The table is replaced by a box: "No orders found", "Check the order ID or RXWeb ref, or clear the filters.", button "Clear filters".

## 62 Enter order

- Link "← Orders", heading "Enter prescription order", text "Copy the details from RXWeb. RXWeb is not linked to Medspoint."
- One card, three columns

| Row | Content |
| --- | --- |
| 1 | How did this order come? * radios: New prescription from GP, "After a GP appointment"; Repeat through NHS App or GP, "NHS App, GP surgery or clinic, or eRD"; Repeat through Medspoint, "Website, BeWell app or pharmacy staff" |
| 2 | Patient * ("[name] · PT-1025"), RXWeb order ref *, then a field that depends on the way |
| 3 | Prescription date *, then fields that depend on the way |
| 4 | Medicines *: Medicine, Strength, Form (selects), Quantity, Days of supply, Start date (inputs), Ends on (text), × to remove. Below: "+ Add medicine" |
| 5 | Checkbox "Set the next reminder" with a hint; Note for the pharmacy team, "Add a short note (optional)" |
| 6 | "Cancel", "Save order" (filled), at the right |

| Screen | Row 2, third field | Row 3, second and third | Reminder |
| --- | --- | --- | --- |
| 62a New from GP | GP * ("Dr. Helen Moss · Sample Park Surgery") | Prescription type *; "No GP request is needed in Medspoint." | Off, "Tick this if the GP made it a repeat" |
| 62b NHS App or GP | Requested through * | Prescription type *; same text | On, "First reminder on 10/01/2027, 10 days left" |
| 62c eRD batch | Requested through *, "eRD batch" | Prescription type *, "eRD"; same text | Off, "eRD patients get no reminder" |
| 62 Medspoint | Approved GP request * ("GPR-0297 · approved 19/12/2026") | Ordered by *; Prescription type * | On, "First reminder on 12/01/2027, 10 days left" |

**63 Validation:** maroon border on each wrong field, icon and message. The reference error is under its field. Medicine errors are under the table, above "+ Add medicine", and name the medicine.

## Order page: 64, 65, 66, 67, 68, 69, 69a

One layout for all states:

- Message, if any. A blue success message goes above the back link. A maroon box goes below the heading
- Link "← Orders", heading "ORD-1256" with the status label, a line of text, buttons at the right
- Cards: **Patient**, with link "View patient": name · patient ID, NHS number, mobile. **Prescription**: "RXWeb ref ...", where it came from, "Repeat · 30 days of supply"
- Medicines table
- **Progress**, at the right: black dot when done, maroon when waiting for stock or failed, empty circle when not reached

| Screen | Status label | Line under the heading | Buttons |
| --- | --- | --- | --- |
| 64 Saved | Order received | [name] · entered on 22/12/2026 | Edit order, Start dispensing (filled) |
| 65 Not enough stock | Not enough stock | [name] · entered on 21/12/2026 | Edit order, View in Inventory (filled) |
| 66, 67 Dispensing | Dispensing | [name] · started on 22/12/2026 at 11:30 | Save and continue later, Finish dispensing (filled) |
| 68 Finished | Dispensing | [name] · dispensed on 22/12/2026 at 11:42 | Print label, Pack order (filled) |
| 69 Delivered | Delivered | [name] · entered on 20/12/2026 | View delivery, View reminder (both outline) |
| 69a Failed | Failed | [name] · entered on 19/12/2026 | View delivery (outline) |

| Screen | Table heading | Columns |
| --- | --- | --- |
| 64, 65 | Medicines | Medicine, Quantity ("30 tablets"), Ends on, In stock, Status ("In stock", "Not enough stock") |
| 66, 67 | Check each medicine | Checked (checkbox), Medicine, Quantity, In stock. Below: "2 of 2 medicines checked" |
| 68 | Medicines | Medicine, Quantity, Stock left, Status ("Dispensed", black, tick) |
| 69, 69a | Medicines | Medicine, Quantity, Ends on, Status ("Delivered" or "Failed") |

Second line of the Prescription card:

| Way | Text |
| --- | --- |
| Medspoint | "From pharmacy staff · GP request GPR-0297". 69 has "Order from: BeWell app" instead. Use the first form for all |
| New from GP | "New prescription from GP" |
| NHS App or eRD | Not drawn. Suggested: "Requested through NHS App" |

**Progress steps**

| Step | Before | After |
| --- | --- | --- |
| Order received | | "22/12/2026 11:15 · [staff]" |
| Dispensing | "Staff collect and check the medicine" | "Started ... · [staff]", then "Finished ... · [staff]" |
| Waiting for stock | replaces Dispensing when stock is short, maroon, with the medicine name | |
| Packed | "A barcode is attached to the package" | "20/12/2026 11:00 · barcode attached" |
| Delivery | "Rider assigned, then out for delivery" | becomes "Out for delivery", "22/12/2026 08:50 · [rider]" |
| Delivered | "The next reminder is on 12/01/2027", or "The next reminder is set after delivery" on 65 | "22/12/2026 09:55 · next reminder 11/01/2027" |
| Delivery failed | replaces Delivered, maroon | "22/12/2026 09:40 · [rider]" |

Leave out the reminder text when no reminder is set.

## No design yet

Ask before inventing a layout. If told to go ahead, reuse the layouts above.

- Edit order
- The order page when Packed or Out for delivery, and buttons for a finished order that was closed before packing (reuse 68 without the message)
- The label that Print label makes
- Cancelling an order (open point B4)
- Undoing a finished dispensing, or a medicine that turns out to be wrong
- Adding a new patient from the order form
- A patient with no approved GP request on way 3
- An order that finishes with too little stock (OR-40)
- Where the note for the pharmacy team shows after saving. No order page has it (B12)
- "This order was changed by someone else"
- Empty list before the first order, loading, and "could not load orders"
- An order page with a masked NHS number
