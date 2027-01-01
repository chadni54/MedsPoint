# Requirements

The HIS IDs were made for this skill.

Basis: **V** in the wireframes "Failed deliveries, returns and delivery history". **M** needed by another module. **N** proposed here and needs approval.

## Permissions

No new code is needed (N).

| Code | Allows here | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `deliveries.view` (exists) | The list, one delivery and its photo | yes | yes | yes | never |
| `orders.view` (exists) | The medicine on the page of one delivery | yes | yes | yes | never |

An Administrator can take `orders.view` away from a user type. Test both.

## Lines of the status history

The second line is the time, then the parts named here, separated by " · ".

| Line | From | Second line | Basis |
| --- | --- | --- | --- |
| Order received | order event `received` | person | V, 125 |
| Packed | order event `packed` | person | V, 125 |
| Scheduled | request event `created` | person | V, 125 |
| Rider assigned | `rider_assigned` and its assignment | the **rider**, not the person who assigned | V, 125 |
| Moved to another rider | `reassigned` and its assignment | the new rider | N |
| Cancelled by the rider | `rider_cancelled` | the rider, the reason | N |
| Date changed | `unassigned` | person, "for 23/12/2026" | N |
| Out for delivery | `out_for_delivery` | the rider | V, 125 |
| Failed | `failed` and its attempt | the rider, the reason | V, 126 |
| Rescheduled | `rescheduled` | person, "for 21/10/2026" | V, 126 |
| Returning to pharmacy | `return_started` | person | N |
| Brought back | `brought_back` | the rider | N |
| Returned to pharmacy | `returned` | person | V, 122 and 123 |
| Delivered | `delivered` | the rider, "photo saved" | V, 125 |
| Delivered to neighbour | `delivered_to_neighbour` | the rider, "photo saved", "no. 14" | V, 126 |
| Cancelled | `cancelled` | person | N |

- Left out on purpose: `edited`, `listed`, `unlisted`. They are on the page of the request.
- For Failed, the time is the attempt (`attempted_at`), not when it was recorded. Add "recorded by Ella Brooks" when staff did it (N).
- An order that gets a new request after a cancelled one has the same Received and Packed lines in both. That is right.

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| HIS-01 | The page lists deliveries: request ID, order ID, patient, rider, type, delivery date, status, last updated | V, 123 |
| HIS-02 | Every delivery is there, with its last status | V, F13 |
| HIS-03 | Search by request ID, order ID or patient | V, 123 |
| HIS-04 | Filter by rider, status, type and date | V, 123 |
| HIS-05 | The date is the delivery date, the last 30 days at first. Deliveries of a later day are then not shown | V, 123; which date N, B2 |
| HIS-06 | The newest delivery date first, then the last update. 25 on a page, loaded by the server | V, 123; the second order and page size N |
| HIS-07 | Delivered to neighbour shows as Delivered in the list, and the filter Delivered finds it | V, 123 and 126 |
| HIS-08 | The rider is the one who has or had it last. The Rider filter also finds deliveries of which the rider made an earlier attempt | V, 123; second sentence N, B3 |
| HIS-09 | The list has no tabs, and "6 of 128" below | V, 123 |
| HIS-10 | Nothing found: a text and "Clear filters" | V, 124 |

**One delivery**

| ID | Requirement | Basis |
| --- | --- | --- |
| HIS-11 | The page shows the patient with the patient ID, the rider, the delivery date and time slot | V, 125 |
| HIS-12 | After a failed attempt it also shows the date of the first attempt | V, 126 |
| HIS-13 | It shows the medicines, the package and the rider's comment | V, 125 and 126 |
| HIS-14 | It shows every status with time, person and comment, oldest first | V, 125 |
| HIS-15 | All attempts stay in the history | V, 126 |
| HIS-16 | It shows the photo that the rider saved | V, 125 |
| HIS-17 | Nothing can be changed here. A link opens the request | V, 125; link N |
| HIS-18 | Without a photo, the card says so for a delivered request, and is left out for all others | N |

**Access**

| ID | Requirement | Basis |
| --- | --- | --- |
| HIS-19 | The server checks the permission on each endpoint, also for the photo. Riders are refused | N |
| HIS-20 | The medicine is sent only with `orders.view` | N, as the form of deliveries |
| HIS-21 | No NHS number, address, contact number or neighbour's name in any answer | N |
| HIS-22 | The photo has no public address and is not kept by the browser | N |
| HIS-23 | Each status change is saved with person and time, in the same transaction | V, F13 |
| HIS-24 | The history cannot be edited or deleted | N |
| HIS-25 | A linked patient record shows as its main record | N, as deliveries |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading | Every delivery with its rider, status, times and comments. | V |
| Nothing found | No deliveries found / Check the spelling, or clear the filters. | V |
| No comment | none | V |
| No photo | No photo was saved. | N |
| Photo cannot be loaded | The photo could not be loaded. Try again. | N |

## Acceptance tests

| Do this | Expect | HIS |
| --- | --- | --- |
| A delivery from order to delivered | The six lines of 125, in this order, with the right people | 14 |
| Fail, reschedule to another rider, deliver | The eight lines of 126. The first rider is on the first attempt, the second on the last line | 12, 15 |
| Reassign before pickup, then look at the first line Rider assigned | It still has the first rider | 14 |
| Return and confirm | The lines up to Returned to pharmacy, and the status Returned | 14 |
| Two events in the same second | In the order in which they were saved | 14 |
| Each value of `DeliveryEventType` | Has a line or is named as left out | 14 |
| Filter Delivered with one delivered to a neighbour | Found | 07 |
| Filter by a rider whose attempt failed, while another delivered | Found | 08 |
| A delivery of tomorrow with "Last 30 days", and with every date | Not shown, then shown | 05 |
| Search for `%`, `_` and 121 characters | Plain text. The last is refused | 03 |
| A status, type or rider that does not exist, and an array in place of a text | 422, never 500 | 04 |
| 25 deliveries on a page | The number of queries does not grow with the rows | 06 |
| One delivery without `orders.view` | No medicine in the answer | 20 |
| Look at every answer | No NHS number, address, contact number, neighbour's name or file path | 21 |
| The photo as a guest, as a rider, and as staff without `deliveries.view` | 401 or 403, no image | 19 |
| The photo of a request without one, and with an unknown ID | 404 | 16 |
| The photo's headers | `private, no-store`, `nosniff`, an image type | 22 |
| POST, PATCH and DELETE on one delivery | 405 | 17, 24 |
| Each endpoint as a guest, as a rider with a session and with a token | 401 or 403 | 19 |
