# Requirements

The RID IDs were made for this skill.

Basis: **V** in the wireframes "Riders, delivery lists and schedule". **A** in `auth-module`, with its ID. **M** needed by another module. **N** proposed here and needs approval.

## Contents

- Permissions
- Statuses
- Form fields
- Requirements
- Messages
- Acceptance tests

## Permissions

Both codes already exist in the database.

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `riders.manage` | The Riders page, add, edit, mark inactive and active | yes | yes | yes | never |
| `riders.reset_pin` | Reset PIN | yes | yes | yes | never |

The deliveries of a rider also need `deliveries.view`, which exists.

Adding a rider, or making one active again, also creates a PIN. `riders.manage` is enough for that (N).

## Statuses

| What | Values | Set by |
| --- | --- | --- |
| Status | Active, Inactive | staff |
| Rider type | In-house ("Own rider"), Freelance ("Gets deliveries assigned by staff") | staff |
| Availability | Available, Not available | the rider, in the app. Available by default |
| PIN | see below | worked out, never saved |

| PIN | When |
| --- | --- |
| Locked | `pin_locked_at` is set |
| Temporary (N) | not locked, and `must_change_pin` is true |
| Set | the rider chose their own PIN |

## Form fields

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Rider name | yes | up to 120 characters | Enter the rider name. |
| Contact number | yes | a full UK mobile number, saved as +447700900123 | Enter a full UK mobile number. |
| Rider type | yes | `in_house` or `freelance`. Nothing selected at first | Choose the rider type. |
| Status | yes | `active` or `inactive`. Active at first | Choose the status. |

All errors are shown at once. The rider ID is never a field.

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| RID-01 | The list shows rider ID, name, contact number, rider type, PIN, deliveries today and status | V, 81 |
| RID-02 | Tabs All, Active and Inactive, each with its count | V, 81 |
| RID-03 | Search by rider name, rider ID or contact number | V, 81 |
| RID-04 | Filter by rider type | V, 81 |
| RID-05 | A locked PIN is marked with a sign and text | V, 81 |
| RID-06 | "Deliveries today" counts every delivery of today that the rider has, also finished ones | V, 81 and 85 |
| RID-07 | Lowest rider ID first, 25 on a page, loaded by the server | V, 81; page size N |
| RID-08 | Nothing found shows the message of screen 90 with Clear filters | V, 90 |

**Add**

| ID | Requirement | Basis |
| --- | --- | --- |
| RID-09 | Staff add a rider with name, contact number, rider type and status | V, 82; AUTH-34 |
| RID-10 | The server gives the rider ID, such as RD-1001. It never changes and is never used again | V, 82 and 86; first number N |
| RID-11 | The server makes a temporary PIN of 6 digits, not a simple one | V, 84; AUTH-20 |
| RID-12 | The PIN is shown once, right after saving, with the rider ID | V, 84; AUTH-34 |
| RID-13 | The rider must choose a new PIN at the first sign in | V, 84; AUTH-22 |
| RID-14 | A new rider is available | V, 84 |
| RID-15 | Missing or wrong fields are marked, and nothing is saved | V, 83 |

**View and edit**

| ID | Requirement | Basis |
| --- | --- | --- |
| RID-16 | The page shows name, status, rider ID, rider type, date added, contact number and availability | V, 85 |
| RID-17 | It shows the state of the PIN, never the PIN, and that it locks after 5 wrong tries | V, 85; AUTH-21 and 23 |
| RID-18 | It lists the rider's deliveries of today: request ID, patient, type, delivery list, status, assigned on, with View | V, 85 |
| RID-19 | Without deliveries: "No deliveries assigned yet" | V, 84 |
| RID-20 | Staff change name, contact number, rider type and status | V, 86 |
| RID-21 | Saving is refused if someone else changed the rider in the meantime | N, as orders |

**Reset PIN**

| ID | Requirement | Basis |
| --- | --- | --- |
| RID-22 | Staff confirm first | V, 87 |
| RID-23 | The old PIN stops working, and a temporary one is shown once | V, 87 and 88; AUTH-22 |
| RID-24 | The reset removes the lock and ends all sessions of the rider | V, 87; A, Sessions |
| RID-25 | The button is not shown for an inactive rider, and the server refuses it | N |

**Inactive and active**

| ID | Requirement | Basis |
| --- | --- | --- |
| RID-26 | Staff confirm first. An inactive rider cannot sign in or get deliveries | V, 89; AUTH-24 |
| RID-27 | With open deliveries it is refused. The box says how many, on any date | V, 89; "on any date" N |
| RID-28 | The same check applies to the Status field on Edit rider | N, from 86 and 89 |
| RID-29 | Becoming inactive ends all sessions at once | A, AUTH-24 |
| RID-30 | "View deliveries" in the box opens the open deliveries of the rider | V, 89 |
| RID-31 | Staff make an inactive rider active again. They get a new temporary PIN, shown once | A, Account status; screen N |

**Access and history**

| ID | Requirement | Basis |
| --- | --- | --- |
| RID-32 | The server checks the permission on each endpoint. Riders are refused | N, as orders |
| RID-33 | These endpoints find riders only. The ID of a staff user gives 404 | N, security |
| RID-34 | Adding, editing, PIN resets and status changes are saved with person and time | A, `auth_events` |
| RID-35 | Riders are never deleted | A, Data |

**Later, with the rider app**

| ID | Requirement | Basis |
| --- | --- | --- |
| RID-36 | The rider switches availability on and off | V, 84 and 97 |
| RID-37 | 5 wrong PINs lock it until staff reset it | V, 85; AUTH-21 |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Added | Adam Price is added as a freelance rider / Give the rider the rider ID and the temporary PIN. The PIN is shown only once. | V |
| Hint under the add form | Medspoint creates the rider ID and a temporary PIN when you save. The rider uses them to log in to the rider app. | V |
| Hint under the edit form | Rider ID RD-1001 cannot be changed. | V |
| Missing details | The rider is not saved / Correct the marked details, then save again. | V |
| Saved | Sam Carter is saved | N |
| Reset, confirm box | Reset the PIN for Sam Carter? / The old PIN stops working. Medspoint creates a temporary PIN. Use this when the rider forgot the PIN or the PIN is locked. | V |
| Temporary PIN | Temporary PIN for Sam Carter / Give this PIN to the rider. It is shown only once. / The rider chooses a new PIN at the next log in. | V |
| Inactive, confirm box | Mark Sam Carter inactive? / An inactive rider cannot log in to the rider app or get deliveries. | V |
| Open deliveries | 4 deliveries are not finished. Reassign them first. | V |
| One open delivery | 1 delivery is not finished. Reassign it first. | N |
| Now inactive | Sam Carter is inactive | N |
| Active, confirm box | Mark Sam Carter active? / The rider gets a new temporary PIN. | N |
| Nothing found | No riders found / Check the rider name or rider ID, or clear the filters. | V |
| No riders at all | No riders yet / Add the first rider. | N |
| Changed by someone else | This rider was changed by someone else. Reload the page to see the latest details. | N |

## Acceptance tests

| Do this | Expect | RID |
| --- | --- | --- |
| Add a rider | 201 with the next RD number and a PIN of 6 digits. Both rows are saved, `must_change_pin` is true | 09 to 14 |
| Open the rider, and search for them, afterwards | The PIN and `pin_hash` are in no answer | 12, 17 |
| Look in `auth_events`, `jobs` and the log after adding and resetting | The PIN is not there | 12, 34 |
| The header of the answer with the PIN | `Cache-Control` has `no-store` | 12 |
| Force the generator to give 111111 and 123456 first | The next one is used | 11 |
| Make a PIN that starts with 0 | Still 6 characters in the answer, and the hash matches | 11 |
| Save with everything missing | 422 with all errors. No row and no gap in the numbers | 15 |
| Contact number `07700 90` | Refused | 15 |
| Send `user_type`, `rider_code`, `is_available` or `pin` | Ignored | 10, 33 |
| **Each endpoint with the ID of an administrator** | 404, and that account has not changed | 33 |
| Each endpoint as a rider, with a session and with a token | Refused | 32 |
| Each endpoint without the permission | 403 | 32 |
| Reset the PIN of a locked rider | The lock and the count are cleared, tokens are gone, the new PIN is temporary | 23, 24 |
| Reset the PIN of an inactive rider | 409 | 25 |
| Mark inactive with one open delivery, next week | 409 with the number 1. Still active | 27 |
| The same with the Status field on Edit | 409 too, and no other field is saved | 28 |
| Mark inactive with only finished deliveries | Saved. Tokens are gone | 26, 29 |
| Assign a delivery and mark inactive at the same moment, on MySQL | Only one of them succeeds | 27 |
| Make active again | A new temporary PIN | 31 |
| Edit with an old version | 409, nothing changed | 21 |
| RD-10000 and RD-9999 | Sorted by number | 07 |
| Search for `07700 900123`, `+447700900123` and `900123` | All find the rider. The number is not in the web address | 03 |
| A list of 25 riders | The number of queries does not grow with the rows | 01 |
| The rider page without `deliveries.view` | No deliveries in the answer | 18 |
