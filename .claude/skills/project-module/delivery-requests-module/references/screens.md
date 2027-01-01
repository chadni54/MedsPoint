# Screens

F7, 76 to 80 and 33 to 35 are from "Medspoint - Packages and delivery requests wireframes.pdf". The others are from "Medspoint - Patients and customers wireframes v2.pdf" and "Medspoint - Orders wireframes.pdf". The pages follow the first one. The shared layout, colours and components are in the `patients-module` skill. Names, numbers and dates on the wireframes are examples.

## F7 Flow

Package ready (74), Create request (78), Scheduled (76, 79), Rider assigned (76a, 98), Out for delivery (rider app), Delivered (69). Other cases: from the patient page (33, 35), no address (34), details change (80), delivery failed (107), nothing found (77).

Screens 98 (assign a rider) and 107 (failed delivery) are not in this PDF. Ask for them before building those steps.

## 76 Delivery requests

- Heading "Delivery requests", text "Every delivery request comes from one order with a ready package." Right: "+ Create delivery request" (filled)
- Tabs: "All (51)", "Scheduled (4)", "Rider assigned (4)", "Out for delivery (4)", "Delivered (37)", "Failed (2)"
- Search: "Search by request ID, order ID or patient"
- Filters: "Type: All", "Status: All", "Delivery date: All"
- Columns: checkbox, Request ID, Patient, Order ID, Type, Created on, Delivery date, Status, Action "View" (outline)
- Newest request first. There is no Rider column
- Only Scheduled rows have a checkbox

Keep from the built page, not drawn (N): the search by phone number, the patient code below the name, and "Date passed" below a passed date. Leave out the checkboxes until Riders exists.

## 76a Selected

The Scheduled tab with 3 rows ticked. Beside the filters: "3 selected", "Clear" (outline), "Assign rider to 3 deliveries" (filled). Opens screen 98.

## 77 Nothing found

The tabs and filters stay. A box: "No delivery requests found", "Check the request ID or order ID, or clear the filters.", button "Clear filters".

## 78 Create, from a package or order

Heading "Create delivery request", below "For order ORD-1256 · package PK-2012". One card, two columns:

| Row | Left | Right |
| --- | --- | --- |
| | "Copy these details by hand from RXWeb". Built as "Check these details with RXWeb", because they are filled in (B9) | |
| 1 | Patient name * | Patient ID (NHS number) * |
| 2 | Contact number * | Prescription reference * |
| 3 | Delivery address *, wide | Postcode *, narrow |
| | line | |
| 4 | Delivery type *: Normal "3 to 4 days", Same day "Delivered today" | Delivery date * |
| 5 | Neighbour name, "If not at home (optional)" | Neighbour door number, "Optional" |
| 6 | Note for the rider, full width | |

Under the note: "Riders see the name, address, neighbour and this note. Do not write medicine details here."

Buttons at the right: "Cancel" (outline), "Create request" (filled).

All six are drawn as normal fields. Built with the first four grey: staff can change only the address and postcode (B9).

## 33 Create, from the patient page

The same form, with "For order ORD-1257" below the heading. Grey box above the card, only when the patient has an open delivery: "This patient already has an active delivery", "DR-3101 · Out for delivery · Sam Carter. Create another only if a separate delivery is needed."

There is no field to choose the order, although a patient can have several that are ready. Keep the built Order field when there is a choice (B12).

## 34 No address

- Below the heading: "For Omar Hussain · PT-1009"
- Maroon box: "No address: delivery request blocked", "Copy the address and postcode from RXWeb, then create the request."
- Name, NHS number and contact number are filled. Prescription reference is empty: "As shown in RXWeb"
- Address ("Enter the address") and Postcode ("Postcode") have a maroon border, with "Add the delivery address." and "Add the postcode."
- "Create request" is grey

There is no order on this screen. Without a ready order, the request stays blocked even with an address (B3).

## 35 Created, from the patient page

Goes to the patient record with the Deliveries tab open. Blue message: "Delivery request DR-3113 created and scheduled for 28/12/2026". Leave out the second line, about the message to the patient, until messages are sent. "Last updated" of a new request says "Now".

The button there says "Add GP request". Elsewhere it is "Create GP request": ask with the `gp-requests-module` before changing it.

## 79 Details

- After creating from an order, package or the list: blue message "Delivery request DR-3114 created and scheduled for 28/12/2026", "Next: assign a rider." Leave out the second line until Riders exists
- "← Delivery requests", heading "DR-3114" with the status, below "Martin Reid · created on 22/12/2026 at 12:10"
- Right: "Edit request" (outline), "Assign rider" (filled, waits for Riders)
- Card **Patient**, link "View patient": name, "Patient ID (NHS number): 000 000 0025", contact number
- Card **Order and package**, link "View package": "ORD-1256 · PK-2012", "Prescription reference: RX-ORD-7805", "Package ready on 22/12/2026 at 12:05"
- Card **Delivery**: "Type: Normal, 3 to 4 days"; "Delivery date: 28/12/2026 · Time slot: chosen in Schedule"; "Address: ... · Postcode: ..."; "Neighbour: not added"; "Note for the rider: ..."; "Rider: not assigned". Leave out the time slot until Schedule exists
- Card **Progress**, at the right:

| Step | Done | Open |
| --- | --- | --- |
| Order received | 22/12/2026 11:15 · Ella Brooks | |
| Packed | 22/12/2026 12:05 · barcode attached | |
| Scheduled | For 28/12/2026 · Ella Brooks | |
| Rider assigned | | Waiting for a rider |
| Out for delivery | | The rider scans the package |
| Delivered | | The next reminder is on 12/01/2027 |

Keep from the built page, not drawn (N): "Cancel request" (outline), and the History of changes below Progress, because DEL-27 needs it (B11, B13).

## 80 Edit

Heading "Edit delivery request DR-3114", below "For order ORD-1256 · Scheduled". The same form as 78. Buttons "Cancel", "Save changes".

The address fields hold the copied address, not the patient's present one.

## 16 Deliveries tab and Current delivery card

Columns: Request ID (link), Order, Type, Delivery date, Rider, Status, Last updated, Proof / note. Newest first.

- No rider: "Not assigned"
- Proof / note: the note now. Later "Photo saved", "Photo saved · no. 14" or the reason it failed
- Last updated: "Today, 10:42" or "20/11/2026 14:10"

| Status | Look |
| --- | --- |
| Scheduled | light grey |
| Rider assigned | light grey (76) |
| Out for delivery | dark grey |
| Delivered | black, tick |
| Delivered to neighbour | light grey |
| Failed | maroon outline, warning sign |
| Returned to pharmacy, Cancelled | not drawn: white with a grey outline (N) |

Card "Current delivery": "DR-3101 · Normal · 22/12/2026", "Status: Out for delivery, since 10:42", "Rider: Sam Carter", "Note: Ring the side door". Without one: "None". Without an address (21): "None", "Blocked until an address is added".

## Other drawn places

- 09: "Create delivery request" in the patient's actions menu
- 25: the Mark inactive box warns "Delivery DR-3101 is still out for delivery." For other statuses, name the status
- 68: "Pack order" opens the form of `packages-module` (72) and the packed order then offers "Create delivery request" as its next step
- 69, 69a: "View delivery" on a delivered or failed order

## Not drawn

- Cancelling a request, and where cancelled requests are shown: built as a proposal, see B7 and B11
- Creating from "+ Create delivery request" on the list. The built page first asks for the patient with `PatientPicker`, then shows the form. Keep it (B12)
- The list when there are no requests at all: "No delivery requests yet", "Create one when an order is packed."
- Details of a request in the later statuses
