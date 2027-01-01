# Screens

From "Medspoint - Riders, delivery lists and schedule wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Schedule" in the Delivery group, below Delivery lists. It stays marked on all screens here, also when staff came from a list.

Leave out every text about a notification until messages are really sent: see requirements.md, Messages.

## F10 Flow

Choose the date (97), Check riders (97), Choose deliveries (97, 97a), Assign rider (98), Rider assigned (95), Rider picks up (rider app). Other cases: no rider chosen (99), change the rider (100, 102), reason is missing (101), change the date (80), rider cancels before pickup (103 to 106).

Screens 95 and 102 are in `delivery-lists-module`, 80 in `delivery-requests-module`.

## 97 Schedule, one day

- Heading "Schedule", text "See who is available and every delivery for one day." Right: "Today" (outline), "‹", the date with a picker, "›"
- **Riders**: Rider ID, Rider name, Rider type, Availability (set by the rider), Deliveries assigned, Action "View" (outline), which opens the rider
- **Deliveries**, with "Select one or more deliveries to assign them together." at the right: checkbox, Request ID, Patient, Type, Delivery list, Time slot, Rider, Status, Action

| Row | Checkbox | Time slot | Rider | Action |
| --- | --- | --- | --- | --- |
| Scheduled | yes | — | Not assigned | Assign rider, Change date (both outline) |
| Rider assigned | no | 09:00–13:00 | name | Reassign, Change date |
| Out for delivery (103) | no | 09:00–13:00 | name | — |

Available and Not available are both light grey badges. The date belongs in the web address (`?date=`), so that a reload keeps it (N). It holds no personal data.

"View" for a rider needs `riders.manage`. Without `deliveries.assign`, leave out the checkboxes and the assign buttons.

The names "‹" and "›" need a text for screen readers: "Previous day", "Next day".

## 97a Deliveries selected

In place of the text at the right: "3 selected", "Clear selection" (outline), "Assign rider to 3 deliveries" (filled). The box in the heading selects all rows of this page that have a checkbox. Another day or page clears the selection (N).

## 98 Assign rider

Heading "Assign rider", below "3 deliveries selected · Normal · 28/12/2026". With both types: "Normal and same day" (N). One card:

| Row | Left | Right |
| --- | --- | --- |
| 1 | Delivery requests: "DR-3114, DR-3113, DR-3116" (grey) | Assigned date and time: "22/12/2026 12:20" (grey) |
| 2 | Delivery date * | Time slot from *, Time slot to * |

Then "Rider *": table with Choose (radio), Rider name, Rider type, Availability (set by rider), Deliveries assigned. A rider who is not available is grey and cannot be chosen.

Below: "Leila Hassan gets a notification: 3 deliveries on 28/12/2026, 09:00–13:00." Buttons "Cancel" (outline), "Assign rider" (filled).

The chosen deliveries do not fit in the web address safely when there are many. Hand them over in memory, and go back to the Schedule after a reload (N). For a list, use `?list=<id>`, and for one delivery `?delivery=<id>`.

## 99 Nothing chosen

Maroon box above the card: "Nothing is assigned", "Choose the time slot and one available rider." The two times have a maroon border and a message below. The riders' table has no message on the drawing: add "Choose one available rider." below it (N).

The maroon lines beside Jack Turner's grey row are a mistake in the drawing.

## 100 Reassign delivery

Heading "Reassign delivery", below "DR-3113 · Amina Rahman · Normal · 28/12/2026 · 09:00–13:00". One card:

- Left "Current rider": "Leila Hassan · Freelance" (grey). Right "New rider *": a list with "Sam Carter · In-house"
- "Reason *", full width, placeholder "Write the reason"
- "The date and time slot stay the same. The new rider gets a notification, and the current rider no longer sees the delivery."
- "Cancel" (outline), "Reassign" (filled)

The list has only available riders, without the current one. Show the number of deliveries behind each name (N): "Sam Carter · In-house · 1 delivery".

## 101 Reassign, missing details

Maroon box: "The delivery is not reassigned", "Choose the new rider and write the reason." Messages below the fields: "Choose the new rider.", "Enter the reason."

Afterwards: screen 102 when staff came from a list, otherwise the Schedule of that day with the message of 102 (N).

## 103 A rider cancelled

Above Riders, a box with a maroon border: "Sam Carter cancelled DR-3110 before pickup", "Reason: Vehicle problem · Cancelled on 22/12/2026 at 12:40 · Assign another available rider." Right: "View" (outline), which opens 104.

- The delivery is the first row, with a checkbox, "Not assigned", and the badge "Rider cancelled" (white with a maroon outline)
- It keeps its slot, 14:00–16:00
- Below: "Showing 1–4 of 24". No Previous and Next are drawn: use `PageButtons`

With several, one box for each, newest first. From the fourth on, one line: "2 more deliveries were cancelled by riders" (N). The box belongs to the date of the delivery. Cancellations of another day are not shown on this page: staff could miss them (open point B6).

## 104 The cancelled delivery

- "← Schedule", heading "DR-3110" with the badge "Rider cancelled", below "Colin Reed · Normal · 22/12/2026 · 14:00–16:00"
- Card **Cancelled by the rider**: "Rider: Sam Carter · RD-1001", "Reason: Vehicle problem", "Cancelled on 22/12/2026 at 12:40, before pickup"
- Card **What to do now**: "The package is still at the pharmacy.", "The delivery has no rider. It is no longer in Sam Carter's app.", "Assign it to another available rider."
- "Assign rider" (filled)

The reason is text from a rider. Show it as text, never with `v-html`.

## 105 Assign after a cancellation

The same form as 98. Below the heading "DR-3110 · Colin Reed · Normal · cancelled by Sam Carter". The date and slot are filled with the old ones. No rider is chosen at first.

## 106 New rider assigned

The Schedule with a blue message "DR-3110 is assigned to Leila Hassan". The box of 103 is gone.

## 76a and 79, in Delivery requests

Checkboxes on Scheduled rows, "3 selected", "Clear", "Assign rider to 3 deliveries", and "Assign rider" on the details page. Both open 98. They belong to DEL-49 and are drawn in `delivery-requests-module`.

The selected requests can have different dates there. The form then starts with an empty date, and says that all of them get the date that is chosen (N, B4).

## Not drawn

- A day without deliveries, and no active riders
- A day in the past: the same page without checkboxes and buttons, except for open deliveries whose date has passed (N)
- The warning before Change date ends an assignment: "Sam Carter has this delivery. With a new date, you must assign a rider again." (N)
- The history of riders of a delivery: in History on the delivery request page (N)
- Everything in the rider app
