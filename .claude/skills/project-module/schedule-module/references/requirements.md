# Requirements

The SCH IDs were made for this skill.

Basis: **V** in the wireframes "Riders, delivery lists and schedule". **M** needed by another module. **N** proposed here and needs approval.

## Contents

- Permissions
- Which action is possible
- Form fields
- Requirements
- Messages
- Acceptance tests

## Permissions

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `deliveries.view` (exists) | The Schedule page, with riders' names and availability | yes | yes | yes | never |
| `deliveries.assign` (new, N) | Assign and reassign. Also make delivery lists, in `delivery-lists-module` | yes | yes | yes | never |
| `deliveries.edit` (exists) | Change date | yes | yes | yes | never |

## Which action is possible

| Request | Assign rider | Reassign | Change date |
| --- | --- | --- | --- |
| Scheduled, also after a rider cancelled | yes | no | yes |
| Rider assigned | no | yes | yes (V, 97; open point B2) |
| Out for delivery | no | no | no (V, 103) |
| Finished or cancelled | no | no | no |

A same-day delivery never has Change date.

## Form fields

**Assign rider (98)**

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Delivery requests | yes | 1 to 50 different ones (N). Shown only | |
| Assigned date and time | | shown only. The server sets it | |
| Delivery date | yes | from today, at most 60 days ahead, as for a request. Today, and read-only, when one of them is same day | Enter a delivery date. |
| Time slot from | yes | every 30 minutes from 08:00 to 20:00 (N). There are no fixed slots | Choose the start time. |
| Time slot to | yes | the same, later than the start. For today, not in the past (N) | Choose the end time. |
| Rider | yes | active and available | Choose one available rider. |

**Reassign (100)**

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Current rider | | shown only | |
| New rider | yes | active, available and not the current one | Choose the new rider. |
| Reason | yes | up to 250 characters, no NHS number | Enter the reason. |

## Requirements

**The day**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-01 | The page shows one day, today at first. Staff choose a date, go one day back or forward, or back to today | V, 97 |
| SCH-02 | It lists the active riders: ID, name, type, availability, deliveries assigned | V, 97 |
| SCH-03 | "Deliveries assigned" is the number for that day, with the earliest start and the latest end: "6 · 09:00–18:00". Without any: "0" | V, 97 and 103 |
| SCH-04 | The number has finished deliveries too, and not the ones that were cancelled or moved | V, 85 and 103 |
| SCH-05 | An inactive rider is shown only on a day when they have deliveries | N |
| SCH-06 | It lists the deliveries of the day: request ID, patient, type, delivery list, time slot, rider, status | V, 97 |
| SCH-07 | Deliveries that need a rider come first, the ones a rider cancelled at the top. Then by start time | V, 97 and 103; exact order N |
| SCH-08 | 25 deliveries on a page, loaded by the server | V, 103; page size N |
| SCH-09 | Cancelled requests are not shown | N |

**Assign**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-10 | Staff select one or more deliveries without a rider and assign them together | V, 97a |
| SCH-11 | Staff can also assign one delivery from its row, a whole list (94), or from Delivery requests (76a, 79) | V |
| SCH-12 | The form shows every active rider with availability and deliveries on the chosen date. Another date loads them again | V, 98; the second N |
| SCH-13 | A rider who is not available is grey and cannot be chosen. The server refuses them too | V, 98 and F10 |
| SCH-14 | Staff choose the date, a start time, an end time and one rider. Without them, nothing is assigned | V, 98 and 99 |
| SCH-15 | A rider can have several deliveries in the same slot. Medspoint does not refuse it | V, 98: "staff see how many, then decide" |
| SCH-16 | Each request becomes Rider assigned, with the person and time. The order stays Packed | V, 95; the order N |
| SCH-17 | If one delivery cannot be assigned, none is | N |
| SCH-18 | If staff choose another date, the requests get that date. One that is in a list for another date leaves it, unless the whole list moves | N, B3 |
| SCH-19 | Afterwards staff return to where they came from: the list (95), the request, or the Schedule (106) | V; the request N |

**Reassign**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-20 | Staff move one delivery to another rider, with a reason | V, 100 |
| SCH-21 | The date and time slot stay the same | V, 100 |
| SCH-22 | The current rider does not see the delivery any more | V, 100 |
| SCH-23 | Without a new rider or a reason, it stays with the current rider | V, 101 |
| SCH-24 | The old rider, the reason, the person and the time are kept in the history | N, from 101: "every change of rider needs a reason" |

**Change date**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-25 | "Change date" opens the edit form of the request (80). With a rider, only the date can be changed there | V, F10; the second N |
| SCH-26 | If the delivery has a rider, the change ends the assignment and the slot, and it must be assigned again. The form says so first | N, B2 |

**A rider cancels before pickup**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-27 | The rider cancels in the app, with a reason, only before pickup | V, 103 and 104 |
| SCH-28 | The delivery has no rider then, and the rider's app does not show it any more | V, 104 |
| SCH-29 | The Schedule shows a box with the rider, delivery, reason and time, until the delivery has a rider again or is cancelled | V, 103; until when N |
| SCH-30 | The row shows "Rider cancelled" and "Not assigned", and keeps its time slot | V, 103 |
| SCH-31 | Its page shows who cancelled, why, when, and what to do now | V, 104 |
| SCH-32 | The assign form is filled with the same date and slot | V, 105 |
| SCH-33 | The rider who cancelled can be chosen again if they are available. Their row has a note "Cancelled this delivery" | N |

**A rider becomes unavailable**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-34 | Deliveries that are already assigned stay with the rider | V, F10 |

**Other pages**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-35 | The delivery request page shows the rider, the time slot and when it was assigned, in the card Delivery and in Progress | M, DEL-43 and screen 79 |
| SCH-36 | The patient record shows the rider of each delivery | M, DEL-29 and 30 |
| SCH-37 | The Delivery requests page has the checkboxes of 76a | M, DEL-49 |

**Access and history**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-38 | The server checks the permission on each endpoint. Riders are refused | N, as orders |
| SCH-39 | No medicines and no NHS number on these pages | N |
| SCH-40 | Saving is refused if someone else changed a delivery in the meantime | N, as orders |
| SCH-41 | Assignments are never deleted | N |

**Later, with Notifications**

| ID | Requirement | Basis |
| --- | --- | --- |
| SCH-42 | The rider gets a notification with the date, time slot and number of deliveries. No patient details in it (N) | V, 95 |
| SCH-43 | Patients get the delivery date in a message | V, 95 |

## Messages

Texts marked * have a part about a notification. Leave that part out until messages are really sent.

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading | See who is available and every delivery for one day. | V |
| Beside Deliveries | Select one or more deliveries to assign them together. | V |
| Selected | 3 selected / Assign rider to 3 deliveries | V |
| Before assigning * | Leila Hassan gets a notification: 3 deliveries on 28/12/2026, 09:00–13:00. Until then: "Leila Hassan gets 3 deliveries on 28/12/2026, 09:00–13:00." (N) | V |
| Nothing chosen | Nothing is assigned / Choose the time slot and one available rider. | V |
| End before start | Choose an end time after the start time. | N |
| Slot has passed | Choose a time slot that has not ended. | N |
| Assigned to a list * | Leila Hassan is assigned to DL-104 / The rider gets a notification: ... | V |
| One assigned * | DR-3110 is assigned to Leila Hassan / Leila Hassan gets a notification: ... | V |
| Several, without a list | 3 deliveries are assigned to Leila Hassan | N |
| Rider not available any more | This rider is not available any more. Choose another one. | N |
| A delivery changed | DR-3114 was changed by someone else. Nothing is assigned. Reload the page to see the latest details. | N |
| Under the reassign form * | The date and time slot stay the same. The new rider gets a notification, and the current rider no longer sees the delivery. | V |
| Not reassigned | The delivery is not reassigned / Choose the new rider and write the reason. | V |
| Reassigned * | DR-3113 is moved to Sam Carter / Sam Carter gets a notification: 1 delivery on 28/12/2026, 09:00–13:00. Leila Hassan no longer sees it. | V |
| Already picked up | This is not possible any more. The delivery is now: Out for delivery. | N, as deliveries |
| NHS number in the reason | Remove the NHS number. | N |
| A rider cancelled | Sam Carter cancelled DR-3110 before pickup / Reason: Vehicle problem · Cancelled on 22/12/2026 at 12:40 · Assign another available rider. | V |
| What to do now | The package is still at the pharmacy. / The delivery has no rider. It is no longer in Sam Carter's app. / Assign it to another available rider. | V |
| A day without deliveries | No deliveries on this day | N |
| No active riders | No active riders / Add a rider first. | N |

## Acceptance tests

| Do this | Expect | SCH |
| --- | --- | --- |
| Assign three deliveries | All are Rider assigned, each with an assignment and an event. The orders are still Packed | 10, 16 |
| Assign three, one of them cancelled by a colleague | Nothing is assigned. The message names it | 17 |
| Assign with an old version of one of them | 409, nothing changed | 17, 40 |
| Assign to an inactive rider, one who is not available, a staff user's ID, and an unknown ID | Refused on `rider_id`, each with the same kind of answer | 13 |
| Assign the same delivery twice at the same moment, on MySQL | One assignment | 16 |
| Assign, and mark the rider inactive, at the same moment, on MySQL | Only one of them succeeds | 13 |
| Assign without slot and rider | 422 with all errors at once | 14 |
| Slot 13:00 to 13:00, 13:00 to 09:00, and 09:10 | Refused | 14 |
| A slot for today that has ended, at 00:30 in summer time | Judged by UK time | 14 |
| Assign a same-day and a normal delivery with tomorrow's date | Refused | 14 |
| Send 51 IDs, the same ID twice, or a text in place of the list | 422, never 500 | 10 |
| Send `assigned_at`, `assigned_by` or `status` | Ignored | 16 |
| Assign with another date | The requests have the new date. Those in a list of the old date leave it | 18 |
| Assign a second delivery in the same slot | Saved | 15 |
| Reassign | The old assignment has an end, the reason and the person. The new one is current. Date and slot are the same | 20, 21, 24 |
| Reassign to the current rider, or without a reason | Refused, nothing changed | 23 |
| Reassign one that is out for delivery | 409 | 20 |
| Change the date of an assigned delivery | The assignment ends, the slot is empty, and it is Scheduled | 26 |
| Cancel an assigned request | 409, as DEL-25. The rider keeps it (open point B5) | 40 |
| The rider cancels | Scheduled again, the slot stays, the box and the badge appear | 27 to 30 |
| Another rider tries to cancel it | 404 | 27 |
| The rider cancels after pickup, and twice | 409 | 27 |
| Assign it again | The box and the badge are gone. The history has both riders | 29, 24 |
| A rider switches availability off | Their deliveries stay | 34 |
| Count the deliveries of a rider with delivered, failed, moved and cancelled ones | Delivered and failed count, moved and cancelled do not | 03, 04 |
| A day with 25 deliveries and 20 riders | The number of queries does not grow with the rows | 06 |
| Look at every answer of these endpoints | No medicines, no NHS number | 39 |
| Each endpoint as a rider, with a session and with a token | Refused | 38 |
| Assign with only `deliveries.view` | 403 | 38 |
