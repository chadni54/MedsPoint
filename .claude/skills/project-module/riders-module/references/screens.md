# Screens

From "Medspoint - Riders, delivery lists and schedule wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar gets a new group "Manage", below Delivery. "Riders" is its first item (permission `riders.manage`). Reports and Notifications are drawn there too, but are not built: leave them out.

## F8 Flow

Add rider (82), ID and PIN (84), Rider logs in (rider app), Assign deliveries (98), Rider delivers (rider app). Other cases: details are missing (83), rider details change (85, 86), PIN forgotten or locked (87, 88), rider stops working (89), nothing found (90).

## 81 Riders

- Heading "Riders", text "In-house and freelance riders who deliver for Medspoint." Right: "+ Add rider" (filled)
- Tabs: "All (5)", "Active (4)", "Inactive (1)"
- Search: "Search by rider name, rider ID or contact number"
- Filter: "Rider type: All"
- Columns: Rider ID, Rider name, Contact number, Rider type, PIN, Deliveries today, Status, Action "View" (outline)
- Below: "Showing 1–5 of 5"

PIN: "Set" as plain text, "Locked" in maroon with a warning sign. "Temporary" is not drawn: plain text (N). Status: a light grey badge for both.

## 90 Nothing found

The tabs and filters stay. A box: "No riders found", "Check the rider name or rider ID, or clear the filters.", button "Clear filters".

## 82 Add rider

Heading "Add rider", below "Fields marked * are required." One card, two columns:

| Left | Right |
| --- | --- |
| Rider name * | Contact number * |
| Rider type *: In-house "Own rider", Freelance "Gets deliveries assigned by staff" | Status *: Active |

Hint below: "Medspoint creates the rider ID and a temporary PIN when you save. The rider uses them to log in to the rider app." Buttons at the right: "Cancel" (outline), "Save rider" (filled).

## 83 Missing details

Maroon box above the card: "The rider is not saved", "Correct the marked details, then save again." Wrong fields have a maroon border and a message below. The message for Rider type is below the two choices.

## 84 Rider added

The page of the new rider, with:

- Blue message "Adam Price is added as a freelance rider", "Give the rider the rider ID and the temporary PIN. The PIN is shown only once."
- "← Riders", heading "Adam Price" with the status, below "RD-1006 · Freelance · added on 22/12/2026"
- Right: "Mark inactive" (outline), "Reset PIN" (outline), "Edit rider" (filled)
- Card **Rider**: "Contact number: 07700 900138", "Rider type: Freelance", "Availability: Available by default"
- Card **Rider app log in**: "Rider ID: RD-1006", "Temporary PIN: 739 204", "The rider chooses a new PIN at first log in"
- "Deliveries on 22/12/2026", with a box: "No deliveries assigned yet", "Assign deliveries from Delivery lists or Schedule."

The PIN is shown in two groups of three. It is a normal page with its own address, so the PIN must be handed over in memory: keep it in a small store that is emptied when the page is left. After a reload, the card says "PIN: temporary, not used yet" (N).

Warn before staff leave while the PIN is still shown (N): they can only get another one with Reset PIN.

## 85 Rider details

The same page for an existing rider:

- Card **Rider**: "Availability today: Available, set by the rider"
- Card **Rider app log in**: "Rider ID: RD-1001", "PIN: set by the rider, staff cannot see it", "Locks after 5 wrong tries". When locked: "PIN: locked. Reset it to let the rider log in." in maroon (N)
- "Deliveries on 22/12/2026": Request ID, Patient, Type, Delivery list, Status, Assigned on, Action "View" (outline), which opens the delivery request
- Below: "Showing 1–5 of 7". No Previous and Next are drawn: use `PageButtons`

The status badges are those of `deliveries/components/DeliveryStatus.vue`.

## 86 Edit rider

Heading "Edit rider", below "Sam Carter · RD-1001". The same form, filled in. Hint: "Rider ID RD-1001 cannot be changed." Buttons "Cancel", "Save changes".

If staff choose Inactive while there are open deliveries, show the message of screen 89 at the Status field (N). If they choose Active for an inactive rider, show the temporary PIN after saving, as on 88 (N).

## 87 Reset PIN, confirm

Box over the page: "Reset the PIN for Sam Carter?", "The old PIN stops working. Medspoint creates a temporary PIN.", "Use this when the rider forgot the PIN or the PIN is locked." Buttons "Cancel" (outline), "Reset PIN" (filled).

## 88 Temporary PIN

The same box: "Temporary PIN for Sam Carter", "Give this PIN to the rider. It is shown only once.", the PIN "518 362" in large letters, "The rider chooses a new PIN at the next log in.", button "Done" (filled).

Close only with Done, not by a click outside the box or Escape (N). Otherwise the PIN is lost by accident.

## 89 Mark inactive, confirm

Box: "Mark Sam Carter inactive?", "An inactive rider cannot log in to the rider app or get deliveries."

With open deliveries, in maroon with a warning sign: "4 deliveries are not finished. Reassign them first." "Mark inactive" is then grey. Buttons: left "View deliveries" (outline), right "Cancel" (outline), "Mark inactive" (filled).

"View deliveries" shows the open deliveries of every date in the table of this page, with a link back to today (N). Without open deliveries, leave out the button and the warning.

## Not drawn

- An inactive rider: the page with the badge Inactive, and "Mark active" in place of "Mark inactive" and "Reset PIN" (N)
- The list when there are no riders: "No riders yet", "Add the first rider." (N)
- The history of a rider. The events are saved, and Activity logs will show them (N)
- All screens of the rider app
