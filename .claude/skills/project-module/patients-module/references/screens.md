# Screens

From the wireframe file "Medspoint - Patients and customers wireframes v2". An older file without "v2" in its name also exists; use v2 where they differ (open-points.md, section B). They are grey wireframes: follow their layout and words, and take colours from the frontend theme.

NHS numbers, names and IDs in the wireframes are samples. Do not put them in the code.

## Shared layout

- **Sidebar:** logo, then four groups.
  - Main: Dashboard, My account
  - Pharmacy: Patients & customers, Reminders, GP requests, Orders, Medicines, Inventory
  - Delivery: Delivery requests, Packages, Delivery lists, Schedule, Failed deliveries, Returns, Delivery history
  - Manage: Riders, Reports, Notifications
- **Top bar:** user name, user type, initials in a circle, menu arrow, at the right.
- **Success message:** blue bar at the top of the content, tick and bold first line, smaller second line.
- **Errors and flags:** maroon, always with a warning icon and text, never colour alone.
- Dates are DD/MM/YYYY. NHS numbers show as `000 000 0000`, mobiles as `07700 900101`.

## 08 List

- Heading "Patients & customers", text "Staff add patients from RXWeb. Check that the patient is not already here before you add a new one."
- Right: "Export CSV/Excel" (outline), "Import" (outline, not in the wireframes), "+ Add patient" (filled)
- Search box, "Search by name, phone, email or NHS number", then "Prescription type: All", "GP: All", "Status: All"
- Columns: Patient ID (underlined link), Name with any flag, NHS number, Contact number, GP, Prescription type, Next reminder, Status, Action ("•••")
- Below: "Showing 1–9 of 9" at the left, Previous and Next at the right, disabled when there is no such page. Leave out "(sample)"

**09 Actions menu:** View patient, Edit patient, Enter prescription order, Create GP request, Create delivery request, Mark inactive.

**10 No results:** the table header stays. Below it, a centred box with the "No results" message and "+ Add patient". "0 results" under the box.

## 11 Add patient

Heading "Add patient", text "Enter the details from RXWeb. Fields marked * are required." One card with three numbered sections.

| Section | Rows |
| --- | --- |
| 1. Patient | NHS number * ("10 digits, as in RXWeb"), Patient name * ("Full name") |
| | Mobile number * ("For SMS messages"), Email ("For reminders and messages") |
| 2. Delivery address | Address * ("House number and street, town", wide), Postcode * ("For example, AB1 2CD") |
| 3. GP and prescription | GP surgery * ("Select GP surgery"), GP name ("Select GP"), GP email (NHSmail) * ("Filled from the GP surgery") |
| | Prescription type * radios: One-off; Repeat, "Needs a GP request each time"; eRD (repeat dispensing), "No GP request; NHS releases each batch" |
| | RXWeb patient reference ("Optional"), Next GP review ("DD/MM/YYYY"), Delivery note for the rider ("For example: ring the side door") |

Buttons at the right: "Cancel", "Save patient". Repeat is selected in the wireframe.

**12 Validation:** maroon border on the field, icon and message under it. In the used NHS number message, "Open that record." is the link. The Next GP review field overlaps the radios in this drawing. That is a drawing mistake; use the layout of 11.

**13 Patient added:** the list, with the blue message above the heading.

## 14 Patient record

- Link "← Patients & customers", then the name as heading, then "PT-1001 · NHS 000 000 0001 · RXWeb ref RX-50001". Leave out the RXWeb part when it is empty
- Buttons at the right, in this order: Mark inactive, Edit patient, Create GP request, Create delivery request (all outline), Enter order (filled)

| Card | Lines |
| --- | --- |
| Contact & address | mobile · email; each address with "(primary)" or "(second address)"; link "+ Add address" |
| GP & prescription | surgery · GP; Prescription type; Next GP review; "Messages: SMS, then email" (fixed text); "Added by [name], [date]" |
| Current delivery | ID · type · date; "Status: Out for delivery, since 10:42"; Rider; Note |

Tabs: Orders, Deliveries, GP requests, Reminders, Messages, Change history. Orders opens first.

| Screen | Columns and notes |
| --- | --- |
| 14 Orders | Order ID, RXWeb ref, Entered on, Medicines, Days of supply, Order from, Status. Medicines show as "Metformin 500 mg, +2 more" with an arrow when there is more than one |
| 15 Order opened | The cell becomes "3 medicines". A grey row below lists each one: "Metformin 500 mg · 60 tablets · 30 days" |
| 16 Deliveries | Request ID, Order, Type, Delivery date, Rider, Status, Last updated, Proof / note. A line below lists the statuses in order |
| 17 GP requests | Request ID, Date, Order from, Medicines, Sent by, Status, Action. "Review and send" when Pending, otherwise "View" |
| 18 Reminders | Order, Medicines, Delivered on, Days of supply, Medicine ends, Reminder date, Channel, Status. Text below explains the 10 day rule |
| 19 Messages | Message, About, Channel, Status, Date and time, Includes |
| 20 Change history | Date and time, What changed, Old value, New value, Changed by, Where. "(empty)" for no value. Newest first. A delivery reference shows after the field: "Delivery date (DR-3101)" |

**21 No address:** maroon "No address on record" in the first card; Current delivery says "None" and "Blocked until an address is added"; Create delivery request is grey. Empty Orders tab: "No orders yet", "Enter the order when the prescription arrives in RXWeb. Add an address before you create a delivery request."

## 22 Edit patient

Same form as 11, filled in. Heading "Edit patient", text "[name] · PT-1001. Every change is saved in the change history." Buttons "Cancel", "Save changes".

**23 Patient updated:** the record, with the blue message above the back link.

## Dialogs

**24 Add delivery address:** "Saved for this patient. You can choose it when you create a delivery." Address *, Postcode *, Label ("For example, Work or Family"), checkbox "Make this the primary address". Buttons "Cancel", "Save address".

**25 Mark inactive:** "Mark [name] inactive?", "The record and history stay in Medspoint. Reminders for this patient stop. You can make the patient active again later." Then the open delivery warning, if there is one. Buttons "Cancel", "Mark inactive".

**26 List after:** blue message, Status shows "Inactive". The drawing still shows a next reminder; build a dash.

**27 Link duplicate records:** "Link duplicate records?", "[name] was added twice. Linking shows both records as one profile. Nothing is deleted." Table: Patient ID, Name, NHS number, Address. Maroon line "Check that the name, NHS number and address match." Buttons "Cancel", "Link records". The drawing does not say what opens this dialog (open point C5).

## Not part of this module

The PDFs also hold screens 28 to 32 (GP requests, older file only) and 33 to 35 (delivery requests). They belong to those modules.

## No design yet

Ask before inventing a layout. If told to go ahead, reuse the layouts above.

- Make a patient active again
- Edit or remove an address
- Undo a link
- Loading, and "could not load patients"
- Choice between CSV and Excel
- Record of an inactive patient, with blocked buttons
- "Not a duplicate" on the Link dialog
- Record with a masked NHS number
- Message when someone else saved first
- GP surgeries and GPs in Settings
- Warning for an inactive GP surgery (PAT-49)
- Medicine details hint beside the delivery note. Screen 33 has suitable words: "Do not write medicine details here."
