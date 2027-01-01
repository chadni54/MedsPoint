# Requirements

The LIST IDs were made for this skill.

Basis: **V** in the wireframes "Riders, delivery lists and schedule". **M** needed by another module. **N** proposed here and needs approval.

## Contents

- Permissions
- Status of a list
- Form fields
- Requirements
- Messages
- Acceptance tests

## Permissions

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `deliveries.view` (exists) | The Delivery lists page and one list | yes | yes | yes | never |
| `deliveries.assign` (new, N) | Create a list, add and remove deliveries. Also assign and reassign, in `schedule-module` | yes | yes | yes | never |

One new code for planning is enough. Whichever of this module and Schedule is built first adds it in its migration.

## Status of a list

Worked out from its deliveries, in this order. The first line that fits counts. Cancelled requests are not in a list any more.

| # | When | Status | Basis |
| --- | --- | --- | --- |
| 1 | at least one delivery is out for delivery | Out for delivery | V, 91 |
| 2 | at least one is Scheduled, so it has no rider | Scheduled | V, 91: "shows which list still needs a rider" |
| 3 | at least one is Rider assigned | Rider assigned | V, 91 |
| 4 | all are finished | Delivered | V, 91 |

- DL-101 is Out for delivery on 91, while 85 shows that one of its deliveries is delivered and one has failed. Line 1 explains that.
- Line 4 also covers a list with a failed delivery. Show the number of failed ones beside the badge: "1 failed" (N, open point B5).
- When the last delivery leaves, the list is closed and has no status (LIST-26).

## Form fields

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Delivery type | yes | `normal` or `same_day`. Normal is selected first | Select the delivery type. |
| Delivery date | yes | a real date, from today, at most 60 days ahead, as for a request. Same day: today, set by the server and read-only | Enter a delivery date. |
| Delivery requests | yes | 1 to 50 different ones (N) that can be added | Choose at least one delivery request. |

## Requirements

**List page**

| ID | Requirement | Basis |
| --- | --- | --- |
| LIST-01 | The page shows list ID, type, delivery date, number of deliveries, rider and status | V, 91 |
| LIST-02 | Tabs All, Normal and Same day, each with its count | V, 91 |
| LIST-03 | Search by list ID, request ID or rider | V, 91 |
| LIST-04 | Filter by delivery date, rider and status | V, 91 |
| LIST-05 | The newest list first, 25 on a page, loaded by the server | V, 91; page size N |
| LIST-06 | A list that needs a rider offers "Assign rider", the others "View" | V, 91 |
| LIST-07 | Without a rider: "Not assigned". With several: their names, or "2 riders" when there is no room | V, 91; several N |
| LIST-08 | Nothing found shows the message of screen 96 with Clear filters | V, 96 |

**Create**

| ID | Requirement | Basis |
| --- | --- | --- |
| LIST-09 | Staff choose the type and the date, then one or more deliveries | V, 92 |
| LIST-10 | The form shows only Scheduled requests of that type and date, with a ready package, without a rider and without a list | V, 92; "of that date" and "without a list" N |
| LIST-11 | Each row shows request ID, patient, delivery address, package ID and status. The form counts the chosen ones | V, 92 |
| LIST-12 | Changing the type or date loads the rows again and clears the choice | N |
| LIST-13 | Without a chosen delivery, nothing is saved | V, 93 |
| LIST-14 | The server gives the list ID, such as DL-104. It never changes and is never used again | V; first number N |
| LIST-15 | After saving, the page of the list opens | V, F9 |

**One list**

| ID | Requirement | Basis |
| --- | --- | --- |
| LIST-16 | The page shows type, date, number of deliveries, time slot, rider, and each delivery with its address, package, rider and status | V, 94 and 95 |
| LIST-17 | Staff add more deliveries of the same type and date, from the same choice as LIST-10 | V, 94 |
| LIST-18 | Staff remove a delivery that has no rider yet. The request stays Scheduled. The last one cannot be removed | V, 94; the last one N |
| LIST-19 | A delivery with a rider offers "Reassign" in place of "Remove" | V, 95 |
| LIST-20 | With one rider, the card shows name, rider ID, type, when assigned and by whom | V, 95 |
| LIST-21 | With several riders, it shows each with the number of deliveries | V, 102 |
| LIST-22 | With several time slots, it shows each of them | N |
| LIST-23 | "Assign rider" opens the form of Schedule with the deliveries that have no rider | V, 94; "without a rider" N |

**Changes from outside**

| ID | Requirement | Basis |
| --- | --- | --- |
| LIST-24 | A request that is cancelled leaves its list | N |
| LIST-25 | A request whose type or date changes leaves its list. The edit form says so first | N |
| LIST-26 | If that was the last delivery, the list closes: it is not shown in the lists any more, and its page says "No deliveries left" | N |
| LIST-27 | A delivery that its rider cancelled stays in the list and needs a rider again | N, F9 and B4 |

**Access and history**

| ID | Requirement | Basis |
| --- | --- | --- |
| LIST-28 | The server checks the permission on each endpoint. Riders are refused | N, as orders |
| LIST-29 | No medicines and no NHS number on these pages | N |
| LIST-30 | Creating, adding and removing are saved with person and time | N, as deliveries |
| LIST-31 | Lists are never deleted | N |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading of the form | Only delivery requests with a ready package and no rider are shown. | V |
| None chosen | No delivery request is chosen / Choose at least one delivery request. | V |
| Nothing to choose | No delivery requests are ready for this type and date. | N |
| Created | Delivery list DL-104 created / Next: assign a rider. **The second line only when riders can be assigned** | N |
| A chosen one is not free any more | DR-3114 can no longer be added. Choose again. | N |
| Added | 2 deliveries added to DL-104 | N |
| Removed | DR-3114 removed from DL-104 | N |
| Removing the last one | A list needs at least one delivery. Add another one first, or cancel the request. | N |
| Nothing found | No delivery lists found / Check the list ID or rider, or clear the filters. | V |
| No lists at all | No delivery lists yet / Create one when packages are ready. | N |

The messages after assigning and reassigning are in `schedule-module`.

## Acceptance tests

| Do this | Expect | LIST |
| --- | --- | --- |
| Create with three requests | 201, the next DL number, all three have the list. They are still Scheduled | 09, 14 |
| Create without requests | 422. No list and no gap in the numbers | 13 |
| Create with the same request twice | Refused | 09 |
| Create with 51 requests | Refused | 09 |
| Send a request of another date, another type, without a package, with a rider, already in a list, or cancelled | Refused each time, and the others are not saved either | 10 |
| Create a same-day list with tomorrow's date | Saved with today's UK date, also at 00:30 in summer. Only requests of today are accepted | 09 |
| Two staff choose the same request at the same moment, on MySQL | One list gets it. The other person gets an error and nothing is saved | 10 |
| Send `status`, `list_code`, `rider_id` or `created_by` | Ignored | 14 |
| Add to a list | The same checks as creating | 17 |
| Remove a request of another list, through this list | 404 | 18 |
| Remove one with a rider | 409 | 18, 19 |
| Remove the last one | 409 | 18 |
| Cancel a request of a list | It leaves the list. The count goes down | 24 |
| Change the date of a request of a list | It leaves the list | 25 |
| Cancel the last request of a list | The list is not on the page any more, and its own page still opens | 26 |
| A list for each mix of statuses | The badge, the filter and the order of the table above agree | 01, 04 |
| A list with two riders, filtered by each of them | Found both times, once each | 04, 21 |
| Search by a rider's name | Found. The name is not in the web address | 03 |
| DL-1000 and DL-999 | Sorted by number | 05 |
| A page of 25 lists | The number of queries does not grow with the rows | 05 |
| Look at every answer of these endpoints | No medicines, no NHS number | 29 |
| Each endpoint as a rider, with a session and with a token | Refused | 28 |
| Create with only `deliveries.view` | 403 | 28 |
