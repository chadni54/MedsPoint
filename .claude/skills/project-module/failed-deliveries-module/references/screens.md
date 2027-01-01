# Screens

From "Medspoint - Failed deliveries, returns and delivery history wireframes.pdf". Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The sidebar has "Failed deliveries" in the Delivery group, below Schedule. It stays marked on all screens here.

Leave out every text about a notification until messages are really sent: see requirements.md, Messages.

## F11 Flow

Delivery fails (rider app), Staff are told (107), Staff review (109), Reschedule (110), Assigned again (112). Other cases: return to pharmacy (113, 114), staff record it (115), details are missing (111, 116), nothing found (108).

"Staff are told" means that it appears in the list. No message to staff is drawn.

## 107 Failed deliveries

- Heading "Failed deliveries" with its text. Right: "Record failed delivery" (filled)
- Tabs: All (4), Needs review (2), Rescheduled (1), Returning (1)
- Search "Search by request ID, patient or rider", then Rider: All, Reason: All, Date: Last 30 days

| Request ID | Patient | Rider | Failure reason | Attempted on | Status | Action |
| --- | --- | --- | --- | --- | --- | --- |
| DR-3104 | Daniel Owusu | Sam Carter | No one home | 22/12/2026 10:20 | Needs review | Review (filled) |
| DR-3112 | Omar Hussain | Leila Hassan | Address not found | 22/12/2026 10:05 | Needs review | Review (filled) |
| DR-3096 | Aisha Khan | Sam Carter | No one home | 21/12/2026 15:40 | Rescheduled | View (outline) |
| DR-3094 | Helen Carter | Leila Hassan | Address not found | 21/12/2026 11:15 | Returning | View (outline) |

Below: "4 of 4". All three badges are light grey.

## 108 No results

The tabs keep their numbers. Box: "No failed deliveries found", "Check the spelling, or clear the filters.", "Clear filters" (outline).

## 109 Review

"← Failed deliveries", heading "DR-3104" with the badge, below "Daniel Owusu · Normal · failed on 22/12/2026 at 10:20". Right: "Return to pharmacy" (outline), "Reschedule" (filled). Four cards, two beside each other:

| Card | Lines |
| --- | --- |
| Failed attempt | Reason: No one home / Rider comments: Rang the side door twice, no answer / Attempt: 22/12/2026 at 10:20 · Rider: Sam Carter |
| Delivery | Address / Contact number / Note for the rider |
| Order and package | ORD-1246 · Package PK-2004 / Prescription reference: RX-ORD-7775 |
| What to do now | the two texts in Messages |

Without `deliveries.assign` leave out "Reschedule", without `deliveries.edit` "Return to pharmacy".

## 110 Reschedule delivery

"← DR-3104", heading "Reschedule delivery", below "DR-3104 · Daniel Owusu · Normal · failed on 22/12/2026: No one home". One card:

- New delivery date *, Time slot from *, Time slot to * in one row
- "Rider *": table with Choose (radio), Rider name, Rider type, Availability (set by rider), Deliveries assigned ("1 · 09:00–13:00"). A rider who is not available is grey and cannot be chosen
- The line "Leila Hassan gets ..."
- "Cancel" (outline), "Reschedule" (filled)

The example is filled. Start with empty fields (N). The heading of the built form in Schedule is "Available now", because availability is one switch: use the same.

## 111 Details missing

Maroon box above the card, maroon borders, and a message below each of the three fields and below the table.

## 112 Rescheduled

Blue box at the top, "← Failed deliveries", heading with the badge "Rider assigned". Right: "View in Schedule" (outline), to the new date. The first three cards are those of 109. The fourth is "New delivery": "New date: 23/12/2026 · Time slot: 14:00–18:00", "Rider: Leila Hassan · Freelance".

## 113 Return, question

A dialog over 109: title "Return PK-2004 to the pharmacy?", the text, "Cancel" (outline), "Return to pharmacy" (filled).

## 114 Return started

Blue box, badge "Returning", right "View return" (outline). The fourth card is "Return": "Sam Carter brings PK-2004 back to the pharmacy.", "Waiting for staff to confirm that it arrived."

## 115 Record failed delivery

"← Failed deliveries", heading and text. One card:

| Row | Left | Right |
| --- | --- | --- |
| 1 | Delivery request * ("DR-3104 · Daniel Owusu") | Rider (grey, filled in) |
| 2 | Failure reason * | Attempt date *, Attempt time * |
| 3 | Rider comments, full width | |

"Cancel" (outline), "Save failed delivery" (filled).

The time is drawn as a list. Use a time field instead, because 10:20 is not a round time (N).

## 116 Record, details missing

Maroon box and the marked fields. What was filled in stays.

## Not drawn

- Loading, a server error and 409: as on `ReassignPage.vue`, with a way back
- No failures at all, and no delivery that is out (texts in Messages)
- Two failed attempts of one request (FAIL-14)
- Package still with the first rider (FAIL-32)
- A returned package that is rescheduled: 110 with "← PK-2004"
- The request page (79): show a link to the newest attempt while it is Failed
- The order page: OR-47 wants the reason of a failed delivery, with "View delivery"
