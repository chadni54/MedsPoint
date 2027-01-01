# Screens

From "Medspoint - Packages and delivery requests wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Packages" in the Delivery group, below Delivery requests.

## F6 Flow

Order dispensed (68), Pack order (72), Attach barcode (72), Package ready (74), Delivery request (78). Other cases: details are missing (73), nothing found (75).

## 71 Packages

- Heading "Packages", text "Pack each dispensed order, attach the barcode and mark the package ready." No button at the right
- Tabs: "All (51)", "To pack (1)", "Ready (8)", "Out for delivery (5)", "Delivered (37)"
- Search: "Search by package ID, order ID or patient"
- Filters: "Status: All", "Date: Last 30 days"
- Columns: Package ID, Order ID, Patient, Delivery request, Status, Ready on, Action
- Below: "Showing 1–8 of 51", Previous, Next

| Row | Package ID | Delivery request | Status | Ready on | Action |
| --- | --- | --- | --- | --- | --- |
| Not packed | — | — | To pack | — | Pack order (filled) |
| Packed, no request | PK-2011 | — | Ready | 21/12/2026 16:10 | Create delivery request (outline) |
| Packed, with request | PK-2010 | DR-3105 | Ready | 21/12/2026 15:30 | View (outline) |

Status looks: To pack and Ready light grey, Out for delivery dark grey, Delivered black with a tick.

Show an action only to those who may do it. Without `orders.dispense`, a To pack row has no button. Without `deliveries.edit`, a Ready row shows View.

## 75 Nothing found

The tabs and filters stay. A box: "No packages found", "Check the package ID or order ID, or clear the filters.", button "Clear filters".

## 72 Pack order

- "← Packages", heading "Pack order ORD-1256", below "Martin Reid · PT-1025 · dispensed on 22/12/2026 at 11:42"
- One card:
  - Patient and Prescription reference, both grey and read-only
  - "Medicines in the package *": table with In package (checkbox), Medicine, Quantity ("30 tablets")
  - "Barcode number *", with the hint beside it: "Attach the barcode to the package, then scan or type the number."
  - At the right: "Cancel" (outline), "Mark package ready" (filled)

Cancel goes back to where staff came from: the list or the order (N). On small screens, the hint goes below the field (N).

## 73 Missing details

- Maroon box above the card: "The package is not ready", "Correct the marked details, then mark the package ready."
- The unticked box has a maroon border. One message below the table, not one for each row
- Barcode field: maroon border, placeholder "Scan or type the barcode", message below

"Go back to the order" in the message should be a link to the order (N).

## 74 Package ready

- Blue message "Package PK-2012 is ready", "Next: create the delivery request."
- "← Packages", heading "PK-2012" with the status, below "Martin Reid · ready on 22/12/2026 at 12:05"
- Right: "Create delivery request" (filled)
- Card **Patient**, link "View patient": name · patient ID, NHS number, mobile
- Card **Order and package**, link "View order": "ORD-1256 · RXWeb ref RX-ORD-7805", "Barcode 7805001", "Delivery request: not created yet"
- "Medicines in the package": Medicine, Quantity
- Card **Progress**, at the right:

| Step | Text |
| --- | --- |
| Order received | 22/12/2026 11:15 · Ella Brooks |
| Dispensing | Finished 22/12/2026 11:42 · Ella Brooks |
| Packed | 22/12/2026 12:05 · barcode attached |
| Delivery | open: "Create the delivery request" |
| Delivered | open: "The next reminder is on 12/01/2027" |

Leave out the reminder text when there is no reminder, or without `reminders.view`.

## Not drawn

- The package page with a delivery request: show its ID as a link in the second card, and "View delivery" (outline) in place of the button. The Delivery step says "Scheduled for 28/12/2026" (N)
- A failed or returned package (B3)
- Changing a wrong barcode (B2)
- The order page after packing: add the package ID and a link to the Prescription card (N)
- Scanning with a camera. A scanner that types like a keyboard needs nothing extra
