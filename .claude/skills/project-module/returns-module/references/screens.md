# Screens

From "Medspoint - Failed deliveries, returns and delivery history wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Returns" in the Delivery group, below Failed deliveries. It stays marked on all screens here.

## F12 Flow

Return starts (113), Rider brings it back (rider app), Waiting (117, 119), Staff confirm (120), Returned (122). Other cases: not confirmed (121), deliver it again (110), nothing found (118).

## 117 Returns

- Heading "Returns" with its text. No button at the right
- Tabs: All (4), Waiting to confirm (2), Returned (2)
- Search "Search by package ID, patient or rider", then Rider: All, Date: Last 30 days

| Package ID | Request ID | Patient | Rider | Rider comments | Returned on | Status | Action |
| --- | --- | --- | --- | --- | --- | --- | --- |
| PK-2004 | DR-3104 | Daniel Owusu | Sam Carter | No one home | 22/12/2026 15:10 | Waiting | Confirm (filled) |
| PK-1999 | DR-3094 | Helen Carter | Leila Hassan | Address not found | 22/12/2026 13:30 | Waiting | Confirm (filled) |
| PK-1987 | DR-3081 | Aisha Khan | Sam Carter | No one home | 18/12/2026 17:05 | Returned | View (outline) |
| PK-1975 | DR-3070 | Ruth Mason | Nadia Ali | Patient moved | 14/12/2026 16:20 | Returned | View (outline) |

Below: "4 of 4". Both badges are light grey. The tab says "Waiting to confirm", the badge "Waiting".

"Confirm" opens 119, where staff check the details first (N). Without `deliveries.edit` it is "View".

## 118 No results

Box: "No returns found", "Check the spelling, or clear the filters.", "Clear filters" (outline).

## 119 Return details

"← Returns", heading "PK-2004" with the badge "Waiting", below "DR-3104 · Daniel Owusu". Right: "Confirm return" (filled).

| Card | Lines |
| --- | --- |
| Return | Rider: Sam Carter / Rider comments: No one home, package not opened / Brought back: 22/12/2026 at 15:10 |
| Failed attempt | Reason: No one home / Attempt: 22/12/2026 at 10:20 / Order: ORD-1246 · Normal |
| Staff confirmation | Not confirmed yet. / Confirm when the package is at the pharmacy. |

Make the request ID a link to the request (N).

## 120 Confirm return

"← PK-2004", heading "Confirm return", below "PK-2004 · DR-3104 · Daniel Owusu · brought back by Sam Carter". One card: Package ID and Returned on (both grey), Comment over the full width, the tick box, "Cancel" (outline), "Confirm return" (filled).

The box is drawn ticked, as an example. It starts empty.

## 121 Not ticked

Maroon box above the card. The tick box has a maroon border and its message below. The comment stays.

## 122 Return confirmed

Blue box at the top. Badge "Returned". Right: "Reschedule delivery" (outline), which opens 110. The card Staff confirmation: "Confirmed by Ella Brooks", "22/12/2026 at 15:25".

Opened later, it is the same page without the blue box.

## Not drawn

- The rider has not brought it back yet: "Not yet" in the list and on 119
- Somebody else confirmed it in the meantime: the message with their name, and the page loads again
- A returned delivery that was rescheduled: no "Reschedule delivery", but a link to the request
- No returns at all, loading and server errors: as on the built pages
