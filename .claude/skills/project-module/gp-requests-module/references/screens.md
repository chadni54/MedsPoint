# Screens

From the wireframe file "Medspoint - GP requests wireframes v2". They are grey wireframes: follow their layout and words, and take colours from the frontend theme. The sidebar, top bar, message styles and date formats are in the `patients-module` skill, under "Shared layout". "GP requests" is the active sidebar item, except on 30, 31 and 32, where it is "Patients & customers".

NHS numbers, names, IDs and emails in the wireframes are samples. Do not put them in the code.

## Flow

| Step | Screens |
| --- | --- |
| Order comes in | 36, 37, 39 |
| Group by end date | 28c, 28d |
| Check the request | 28, with 28a, 28b and 29 as variants |
| Send to GP | 30, 41, and 42 when the email fails |
| Wait for the GP | 38, 40 |
| Record decision | 31, 32 |
| Approved, rejected | 44a, then 62 (Orders); 43 |

## 36 List, All

- Heading "GP requests", text "Repeat prescription requests from the website, BeWell app and pharmacy staff." Right: "+ New GP request" (filled)
- Tabs in this order: All, Pending, Email failed, Sent, Approved, Partly approved, Rejected, each with its count: "Pending (7)"
- Search box "Search by patient, request ID or medicine", then "GP: All", "Order from: All", "Date: Last 30 days"
- Columns: Request ID (underlined link), Patient, Order from, Medicines ("Omeprazole 20 mg, +1 more"), GP, Requested on, Status, Action
- Below: "Showing 1–8 of 30", Previous and Next

| Status | Label style | Action |
| --- | --- | --- |
| Pending | grey | Review and send (filled) |
| Review due, Too early | maroon outline, warning icon | Review and send (filled) |
| Sent | grey | Record decision (outline) |
| Email failed | maroon outline, warning icon | Send again (outline) |
| Approved | black, tick | View (outline) |
| Partly approved | grey | View (outline), from screen 32 |
| Rejected | maroon outline, warning icon | View (outline) |

**37 Pending:** same columns. Below: "Showing 1–7 of 7. Oldest requests should be sent first."

**38 Sent:** columns Request ID, Patient, Medicines, GP, Sent by, Sent on, Waiting ("4 days", "1 day"), Action. Below: "Longest wait first."

**44 No results:** the table header stays. Centred box: "No GP requests found", "Try another tab, or change the search and filters.", button "Clear filters". The tab counts still show.

## 39 New GP request, choose patient

- Heading "New GP request", text "Use this when a patient orders through pharmacy staff. Website and BeWell orders appear here as Pending."
- Patient * search box, "2 patients found", table: Patient ID, Name, NHS number, GP, Prescription type, then "Select" or the grey text "Not needed"
- Maroon box for an eRD result: "[name] is an eRD patient", "No GP request is needed. The NHS releases each batch on schedule."
- Buttons "Cancel", "+ Add new patient"
- The search matches any part of the name: "Ra" finds both Nora and Rahman

## 28c Separate requests

- Heading "New GP request", text "[name] · PT-1001 · Repeat · [GP]. Medicines are grouped by the date they end."
- One card per group: "Request 1" with label "Send now" (black) or "Too early" (grey). Columns: Medicine, Quantity, Ends on, First reminder
- A group that is ready: "These end within the same 7 days, so they go in one request." and "Check and send" (filled)
- A group that is early: "Opens on 11/01/2027. The GP may reject it before this date." No button
- "First reminder" shows the group's date on every row, not each medicine's own date
- Grey box: "Medication synchronisation", "In the last 2 supplies, these medicines ended more than 7 days apart. Staff can ask the GP for a one-off short supply, so that all medicines end on the same day." Buttons "Add to GP request", "Dismiss". Show it only when the flag is open

## 28d Synchronise medicines

As 28, with these differences:

- Text "Ask the GP for a one-off short supply, so that all medicines end on 20/01/2027."
- Medicines table, read only: Medicine, Ends on, Short supply ("21 days" or "Not needed"), New end date
- "Message to GP" is filled with the short supply text

## 28 Review and send

- Heading "GP request GPR-0312", text "Status: Pending. Check the patient and medicines, then send the request to the GP."
- Row 1: Patient (locked), NHS number (locked), Order from *
- Medicines *: Medicine (select), Ends on (text), Strength (select), Quantity (input), Remove (×). Below: "+ Add medicine" and "Medicines that end within the same 7 days go in one request."
- Send to GP by * radios: NHSmail, "Medspoint sends the email"; GP online portal, "Staff send it on the GP website, then mark it as sent here"
- Row: GP surgery, GP name, GP email (NHSmail) *
- Message to GP, "Add a short note (optional)"
- Buttons "Cancel", "Save as Pending", "Send to GP" (filled)

**28a Review due, 28b Too early:** the same form with a maroon box above the card. Words are in requirements.md, "Messages".

**29 Validation:** maroon border on each wrong field, icon and message under it. The medicine errors share one line under the table: "Omeprazole 20 mg is added twice. Remove one row. Enter a quantity for each medicine." The empty quantity shows "Required".

## 41 Mark as sent

Dialog over the list: "Mark GPR-0311 as sent?", "You chose the GP online portal. Send the request on the GP website first, then mark it as sent here." Date sent * (today), Portal reference ("Optional"), Note ("Add a short note (optional)"). Buttons "Cancel", "Mark as sent".

The list behind this dialog shows 3 rows and no flags. That is a drawing shortcut; use 37.

## 30 Sent, 32 Decision saved

The patient record (`patients-module`, screen 14) on its GP requests tab, with the blue message above the back link.

- Columns: Request ID, Date, Order from, Medicines, Sent by ("NHSmail, 22/12/2026", "GP portal, 17/11/2026"), Status, Action
- Status here reads "Sent, waiting for GP"
- Actions: "Record decision" when Sent, "Enter order" when approved or partly approved with no order yet, otherwise "View"
- 32 adds a maroon box under the table for each rejection: "Folic acid 5 mg was rejected: medication review needed", "Ask the patient to contact the GP surgery.", button "Mark patient told"

## 40 Request details

- Link "← GP requests", heading "GPR-0308" with the status label, text "[name] · requested on 18/12/2026"
- Cards: **Patient**, with link "View patient": name · patient ID, NHS number, mobile. **GP and request**: GP · surgery, email, "Order from: BeWell app"
- Medicines table: Medicine, Quantity ("28 tablets"), GP decision, Reason ("—" when empty)
- **Progress**, at the right: black dot when done, maroon when failed or rejected, empty circle when not reached

| Screen | Status | Buttons | GP decision column | Progress steps |
| --- | --- | --- | --- | --- |
| 40 | Sent | View email, Record decision (filled) | Waiting | Order received; Sent to GP; GP decision, "Waiting for 4 days"; Prescription in RXWeb, "Staff check RXWeb after approval"; Order entered, "Delivery flow starts" |
| 42 | Email failed | Edit GP email, Send again (filled) | Not sent | Order received; Email to GP failed (time · address); GP decision, "Not started"; the last two as on 40 |
| 44a | Approved | View email, Enter order (filled) | Approved | Order received; Sent to GP; GP approved, "21/12/2026 · recorded by [name]"; Enter order, "When the prescription arrives in RXWeb" |
| 43 | Rejected | Create new request (outline) | Rejected, with the reason | Order received; Sent to GP; GP rejected; Patient told, "Not done yet" |

42 has the "Email failed" box above the cards. 43 has a box "The GP rejected this request", "Tell the patient and ask them to contact the GP surgery.", with "Mark patient told".

Order received shows time and source. Sent to GP shows time, method and staff name.

## 31 Record GP decision

- Heading "Record GP decision", text "GPR-0312 · [name] · sent to [GP] by NHSmail on 22/12/2026"
- Decision for each medicine *: Medicine, Quantity, GP decision (select), Reason if rejected (input only when Rejected, otherwise "—")
- Date of GP reply *, Reply received by *, Note
- Buttons "Cancel", "Save decision"
- Below the card: "If a medicine is approved, the prescription arrives in RXWeb and staff enter the order. If a medicine is rejected, ask the patient to contact the GP."

## Build differently from the drawing

From SRS section 8. The first is needed for the feature; the other three depend on approval.

| Screen | Drawing | Build |
| --- | --- | --- |
| 28, 42 | Staff can type the GP email | A correction for this request only (GP-27) |
| 28 | No choice for a patient who replied to a reminder | Add "Reminder reply" |
| 29 | Accepts any valid address | Accept only nhs.net |
| 31 | Only NHSmail as the way the reply came | NHSmail, GP online portal, RXWeb, Phone |

## No design yet

Ask before inventing a layout. If told to go ahead, reuse the layouts above.

Listed in the SRS:

- View email
- Add a medicine to an open Pending request for the same 7 days
- Warning that the same medicine is already requested
- Correct a saved decision
- "This request was changed by someone else"

Found while reading the wireframes:

- Choosing the medicines of a new request, between 39 and 28c (open point B1)
- An email that is still being sent or retried (B2)
- Details of a Pending or Partly approved request
- Edit GP email on 42, and changing a failed request to the portal
- Where the synchronisation flag shows outside 28c (B12)
- An inactive patient in the results of 39
- Loading, and "could not load GP requests"
