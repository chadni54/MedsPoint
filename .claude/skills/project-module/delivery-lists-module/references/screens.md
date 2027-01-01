# Screens

From "Medspoint - Riders, delivery lists and schedule wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Delivery lists" in the Delivery group, below Packages.

## F9 Flow

Ready requests (76), Create list (92), List saved (94), Assign rider (98), Rider assigned (95). Other cases: none chosen (93), change the rider (100, 102), nothing found (96), rider cancels before pickup (103 to 106).

Screen 76 is in `delivery-requests-module`. Screens 98, 100 and 103 to 106 are in `schedule-module`.

## 91 Delivery lists

- Heading "Delivery lists", text "Group ready deliveries by type and date, then assign a rider." Right: "+ Create delivery list" (filled)
- Tabs: "All (24)", "Normal (17)", "Same day (7)"
- Search: "Search by list ID, request ID or rider"
- Filters: "Delivery date: All", "Rider: All", "Status: All"
- Columns: List ID, Type, Delivery date, Deliveries, Rider, Status, Action
- Below: "Showing 1–6 of 24", Previous, Next

| Status | Look | Action |
| --- | --- | --- |
| Scheduled | light grey | Assign rider (filled) |
| Rider assigned | light grey | View (outline) |
| Out for delivery | dark grey | View |
| Delivered | black, tick | View |

The list ID is also a link to the page (N), because a Scheduled row has no View. Without `deliveries.assign`, every row shows View.

## 96 Nothing found

The tabs and filters stay. A box: "No delivery lists found", "Check the list ID or rider, or clear the filters.", button "Clear filters".

## 92 Create delivery list

Heading "Create delivery list", below "Only delivery requests with a ready package and no rider are shown." One card:

- Left "Delivery type *": Normal "3 to 4 days", Same day "Delivered today". Right "Delivery date *"
- "Delivery requests *": table with Choose (checkbox), Request ID, Patient, Delivery address, Package ID, Status
- Below: "3 chosen". At the right "Cancel" (outline), "Save list" (filled)

For Same day, the date is today and grey (N). When the type or date changes, the table loads again and the choice is cleared (N).

## 93 None chosen

Maroon box above the card: "No delivery request is chosen", "Choose at least one delivery request." The rows are not marked. "0 chosen".

## 94 One list, without a rider

- "← Delivery lists", heading "DL-104" with the status, below "Normal · 28/12/2026 · 3 deliveries"
- Right: "Add deliveries" (outline), "Assign rider" (filled)
- Card **List**: "Type: Normal, 3 to 4 days", "Delivery date: 28/12/2026 · Time slot: chosen in Schedule"
- Card **Rider**: "Not assigned"
- "Deliveries in this list": Request ID, Patient, Delivery address, Package ID, Rider, Status, Action "Remove" (outline)

"Add deliveries" opens a box with the table of 92 for the type and date of this list, and the button "Add 2 deliveries" (N, not drawn). "Remove" asks no question, because the request can be added again (N).

## 95 One list, rider assigned

After assigning on 98, when staff came from a list:

- Blue message "Leila Hassan is assigned to DL-104". The second line, "The rider gets a notification: 3 deliveries on 28/12/2026, 09:00–13:00. Patients get the delivery date in a message.", only when messages are really sent
- No buttons at the right
- Card **List**: "Time slot: 09:00–13:00"
- Card **Rider**: "Leila Hassan · RD-1002 · Freelance", "Assigned on 22/12/2026 at 12:20 · Ella Brooks"
- The action of each row is "Reassign" (outline), which opens screen 100

## 102 One list, two riders

After reassigning one delivery on 100, when staff came from a list:

- Blue message "DR-3113 is moved to Sam Carter". The second line names the notification: see 95
- Card **Rider**: "Leila Hassan · 2 deliveries", "Sam Carter · 1 delivery"

## Not drawn

- A list where only some deliveries have a rider: each row shows its own action, and the page keeps "Add deliveries" and "Assign rider" (N, B3)
- A list that is out or finished: no buttons, and "—" as the action of rows that cannot change (N, as on 103)
- A list without deliveries (LIST-26), and the page without any list
- The history of a list: below the table, as on the delivery request page (N)
- Printing a list. Ask first (open point C2)
