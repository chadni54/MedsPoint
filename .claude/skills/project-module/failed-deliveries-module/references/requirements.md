# Requirements

The FAIL IDs were made for this skill.

Basis: **V** in the wireframes "Failed deliveries, returns and delivery history". **M** needed by another module. **N** proposed here and needs approval.

## Contents

- Permissions
- Badges
- Form fields
- Requirements
- Messages
- Acceptance tests

## Permissions

No new code is needed (N). See open point C1.

| Code | Allows here | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `deliveries.view` (exists) | The list and the page of an attempt | yes | yes | yes | never |
| `deliveries.edit` (exists) | Record a failed delivery, start a return | yes | yes | yes | never |
| `deliveries.assign` (exists) | Reschedule, because it chooses a rider | yes | yes | yes | never |

## Badges

Worked out for each attempt. The first line that fits counts.

| # | When | Badge in the list | Tab | Basis |
| --- | --- | --- | --- | --- |
| 1 | it has a return that is not confirmed | Returning | Returning | V, 107 and 114 |
| 2 | it was rescheduled, also after a return | Rescheduled | Rescheduled | V, 107 |
| 3 | its return is confirmed | not in the list | none | N, open point B5 |
| 4 | none of these | Needs review | Needs review | V, 107 |

The page of a rescheduled attempt shows the status of the request in its heading, such as "Rider assigned" (V, 112). The list shows "Rescheduled".

| Badge | Reschedule | Return to pharmacy | View return |
| --- | --- | --- | --- |
| Needs review | yes | yes | no |
| Returning | no (N, B4) | no | yes |
| Rescheduled | no | no | only if there was one |
| Return confirmed | yes (V, 122) | no | yes |

## Form fields

**Record failed delivery (115)**

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Delivery request | yes | Out for delivery. Shown with the patient's name | Choose a delivery request. |
| Rider | | shown only. From the current assignment | |
| Failure reason | yes | one of the list in B3 | Choose a reason. |
| Attempt date | yes | a real UK date, not in the future | Choose the date. |
| Attempt time | yes | HH:MM. With the date: not in the future, not before the rider left | Choose the time. |
| Rider comments | no. Required for "Other" (N) | up to 250 characters, no NHS number | What did the rider say? (placeholder) |

**Reschedule (110)**

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| New delivery date | yes | from today to 60 days ahead, as `DeliveryDates`. Also for a same-day delivery | Choose the new date. |
| Time slot from | yes | as in Schedule: every 30 minutes from 08:00 to 20:00 | Choose the start time. |
| Time slot to | yes | later than the start, and not over yet | Choose the end time. |
| Rider | yes | active and available | Choose one available rider. |

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| FAIL-01 | The page lists failed attempts: request ID, patient, rider, failure reason, attempted on, status | V, 107 |
| FAIL-02 | Tabs All, Needs review, Rescheduled and Returning, each with its count. They add up to All | V, 107 |
| FAIL-03 | Search by request ID, patient or rider | V, 107 |
| FAIL-04 | Filter by rider, reason and date. The date is the attempt, the last 30 days at first | V, 107 |
| FAIL-05 | The date filter never hides Needs review and Returning, however old they are | N: a package must not be forgotten |
| FAIL-06 | Needs review first, then the newest attempt. 25 on a page, loaded by the server | V, 107; page size N |
| FAIL-07 | Needs review has "Review", the others have "View" | V, 107 |
| FAIL-08 | Nothing found: a text and "Clear filters" | V, 108 |
| FAIL-09 | The rider in the list is the one who made this attempt, not the new one | V, 107 |
| FAIL-10 | A delivery that failed twice has two rows | N |

**Review**

| ID | Requirement | Basis |
| --- | --- | --- |
| FAIL-11 | The page shows the reason, rider comments, attempt time and rider | V, 109 |
| FAIL-12 | It shows the address, contact number and note for the rider, and the order, package and prescription reference | V, 109 |
| FAIL-13 | It says what staff can do now | V, 109 |
| FAIL-14 | Earlier failed attempts of the same request are shown, with a link | N |

**Record by staff**

| ID | Requirement | Basis |
| --- | --- | --- |
| FAIL-15 | Staff record a failed delivery when the rider cannot do it in the app | V, 115 |
| FAIL-16 | Only requests that are out with a rider can be chosen | V, 115 |
| FAIL-17 | The rider is filled in and cannot be changed | V, 115 |
| FAIL-18 | Without the required fields nothing is saved, and every missing field is marked | V, 116 |
| FAIL-19 | The request and the order become Failed. The attempt keeps the date, slot, rider, time and person who recorded it | N |
| FAIL-20 | The page of the new attempt opens afterwards | N |
| FAIL-21 | One attempt is saved for each assignment, also when rider and staff record it together | N |

**Reschedule**

| ID | Requirement | Basis |
| --- | --- | --- |
| FAIL-22 | Staff choose a new date, time slot and one available rider | V, 110 |
| FAIL-23 | The form shows every active rider with availability and deliveries on the chosen date. Another date loads them again | V, 110; second sentence N |
| FAIL-24 | A rider who is not available cannot be chosen, and the server refuses them | V, 110 |
| FAIL-25 | Without the details nothing is saved, and the fields are marked | V, 111 |
| FAIL-26 | The same request becomes Rider assigned, with the new date, slot and rider | V, 112 and 126 |
| FAIL-27 | The order becomes Packed again, so that the next pickup works | N |
| FAIL-28 | The request leaves its delivery list | N, as LIST rules |
| FAIL-29 | The page shows the failed attempt and the new delivery, and "View in Schedule" on the new date | V, 112 |
| FAIL-30 | A same-day delivery can get another date, and keeps its type | V, 126 |
| FAIL-31 | A returned package can be delivered again with the same form | V, F12 and 122 |
| FAIL-32 | The form says when the package is still with the first rider | N, B2 |

**Return**

| ID | Requirement | Basis |
| --- | --- | --- |
| FAIL-33 | "Return to pharmacy" asks first, and names the package and rider | V, 113 |
| FAIL-34 | After that the badge is Returning, and "View return" opens the return | V, 114 |

**Access and history**

| ID | Requirement | Basis |
| --- | --- | --- |
| FAIL-35 | The server checks the permission on each endpoint. Riders are refused | N |
| FAIL-36 | No medicines and no NHS number in any answer | N |
| FAIL-37 | Saving is refused if someone else changed the delivery in the meantime | N |
| FAIL-38 | Attempts are never changed or deleted. Only the rescheduling is added | N |
| FAIL-39 | A rider who still has a package of a failed delivery cannot be made inactive | N, M for RID-27 |
| FAIL-40 | An order with a failed request does not get a second request | N, M for DEL-10 |

**Later, with Notifications**

| ID | Requirement | Basis |
| --- | --- | --- |
| FAIL-41 | The new rider gets a notification and the patient gets the new date | V, 110 and 112 |

## Messages

Texts marked * have a part about a notification. Leave that part out until messages are really sent.

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading | Deliveries that riders could not complete. Staff reschedule them or return the package to the pharmacy. | V |
| Nothing found | No failed deliveries found / Check the spelling, or clear the filters. | V |
| No failures at all | No failed deliveries / They appear here when a rider could not complete a delivery. | N |
| What to do now | Reschedule: deliver it again on a new date. / Return to pharmacy: the package comes back to staff. | V |
| Under Record failed delivery | For a delivery that is out with a rider, when the rider cannot record it in the app. | V |
| Record, details missing | The failed delivery is not saved / Complete the marked fields. | V |
| Nothing is out | No delivery is out with a rider now. | N |
| Time in the future | Choose a time that has passed. | N |
| Time before pickup | The rider had not left yet at this time. | N |
| NHS number | Remove the NHS number. | N, as deliveries |
| Recorded | DR-3104 is recorded as failed / Reschedule it or return the package. | N |
| Recorded already | This is not possible any more. The delivery is now: Failed. | N, as deliveries |
| Package with the first rider | Sam Carter still has PK-2004. It must be handed to the new rider. | N |
| Before rescheduling * | Leila Hassan gets a notification: 1 delivery on 23/12/2026, 14:00–18:00. The patient gets the new date. Until then: "Leila Hassan gets this delivery on 23/12/2026, 14:00–18:00." (N) | V |
| Reschedule, details missing | The delivery is not rescheduled / Choose the new date, the time slot and one available rider. | V |
| Rescheduled * | DR-3104 is rescheduled for 23/12/2026 / Leila Hassan gets a notification: ... | V |
| Return, question | Return PK-2004 to the pharmacy? / Sam Carter brings the package back. The delivery is not tried again unless staff reschedule it. Staff confirm when the package arrives. | V |
| Return started | PK-2004 is returning to the pharmacy / Confirm it in Returns when the package arrives. | V |
| Second request for the order | This order has a failed delivery: DR-3104. Reschedule that one. | N |
| Rider becomes inactive | 1 package is still with this rider. Confirm its return or hand it over first. | N |

## Acceptance tests

| Do this | Expect | FAIL |
| --- | --- | --- |
| Record a failure for a request that is out | Request and order are Failed, one attempt with date, slot and assignment, an event in both histories | 15, 19 |
| Record it for one that is Scheduled, Rider assigned, Delivered or Cancelled | 409, nothing saved | 16 |
| Send `rider_id`, `status` or `recorded_by` | Ignored | 17, 19 |
| Send nothing | 422 with every missing field at once | 18 |
| A time in the future, a time before pickup, 31/02, text and an array as date | 422, never 500 | 18 |
| An attempt at 00:30 in summer time | Judged by UK time, saved in UTC | 19 |
| A comment with an NHS number, with `<script>`, and with 251 characters | Refused. Saved and shown as text. Refused | 18 |
| Record twice at the same moment, on MySQL | One attempt, the other gets 409 | 21 |
| Reschedule to another rider | Rider assigned, new date and slot, order Packed, no list, old assignment ended, a new one is current | 26, 27, 28 |
| Look at the attempt afterwards | It still has the old date, slot and rider | 09, 38 |
| Reschedule to the same rider | Saved, with a new assignment | 26 |
| Reschedule to an inactive or unavailable rider, a staff user's ID and an unknown ID | 422 on `rider_id`, all with the same answer | 24 |
| Reschedule without details | 422 with all errors at once, nothing changed | 25 |
| Reschedule a same-day delivery to tomorrow | Saved, type Same day | 30 |
| Reschedule one whose package is returning | 409 | 31 |
| Reschedule after the return is confirmed | Saved | 31 |
| Reschedule twice, and with an old version | 409, one new assignment | 37 |
| Reschedule and start a return at the same moment, on MySQL | Only one succeeds | 37 |
| Reschedule an old attempt of a request that failed again | 409 | 37, 10 |
| Fail, reschedule, fail again | Two rows, the first Rescheduled, the second Needs review | 10 |
| Create a new request for the failed order, on the form and with the API | Refused, with the DR number | 40 |
| Make the rider inactive while the package is not back | 409 | 39 |
| An attempt of 40 days ago that needs review | Shown with the filter "Last 30 days" | 05 |
| Search for `%`, `_` and 121 characters | Plain text. The last is refused | 03 |
| 25 attempts on a page | The number of queries does not grow with the rows | 06 |
| Look at every answer | No medicines, no NHS number | 36 |
| Each endpoint as a guest, as a rider with a session and with a token, and as staff without the permission | 401 or 403 | 35 |
