# Requirements

The RET IDs were made for this skill.

Basis: **V** in the wireframes "Failed deliveries, returns and delivery history". **M** needed by another module. **N** proposed here and needs approval.

## Permissions

No new code is needed (N). See open point C2.

| Code | Allows here | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `deliveries.view` (exists) | The list and the page of a return | yes | yes | yes | never |
| `deliveries.edit` (exists) | Confirm return | yes | yes | yes | never |
| `deliveries.assign` (exists) | "Reschedule delivery", which opens the other module | yes | yes | yes | never |

## Steps of a return

| Step | Saved | Badge | Request | Set by |
| --- | --- | --- | --- | --- |
| Started | `started_at` | Waiting | Failed | staff, on 113 |
| Brought back | `brought_back_at`, rider's comment | Waiting | Failed | the rider, in the app |
| Confirmed | `confirmed_at`, person, comment | Returned | Returned | staff, on 120 |

## Form fields

**Confirm return (120)**

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Package ID | | shown only | |
| Returned on | | shown only. When the rider brought it back. Empty: "Not recorded by the rider" (N) | |
| Comment | no | up to 250 characters, no NHS number | Add a comment if needed (placeholder) |
| I have checked the package ID and the package is at the pharmacy | yes | must be ticked. Starts empty (N) | Tick the box to confirm. |

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| RET-01 | The page lists returns: package ID, request ID, patient, rider, rider comments, returned on, status | V, 117 |
| RET-02 | Tabs All, Waiting to confirm and Returned, each with its count | V, 117 |
| RET-03 | Search by package ID, patient or rider | V, 117 |
| RET-04 | Filter by rider and date, the last 30 days at first | V, 117 |
| RET-05 | The date filter never hides a return that waits | N: a package must not be forgotten |
| RET-06 | Waiting first, the longest wait on top. Then the newest returned. 25 on a page, loaded by the server | V, 117; order of waiting and page size N |
| RET-07 | Waiting has "Confirm", Returned has "View" | V, 117 |
| RET-08 | Nothing found: a text and "Clear filters" | V, 118 |
| RET-09 | A return appears as soon as staff start it. Until the rider records it, "Returned on" is "Not yet" | V, 114 and F12; text N |
| RET-10 | Without a comment from the rider, the list shows the failure reason | V, 117 shows "No one home"; rule N |

**One return**

| ID | Requirement | Basis |
| --- | --- | --- |
| RET-11 | The page shows the rider, the rider's comment and when it was brought back | V, 119 |
| RET-12 | It shows the failed attempt: reason, time, order and delivery type | V, 119 |
| RET-13 | It shows the staff confirmation: not yet, or who and when | V, 119 and 122 |
| RET-14 | The staff comment is shown after the confirmation | N |

**Confirm**

| ID | Requirement | Basis |
| --- | --- | --- |
| RET-15 | Staff can confirm also when the rider did not record it | N: the app may fail, and the package is there |
| RET-16 | Without the tick nothing is saved, and the box is marked | V, 121 |
| RET-17 | The server saves the person, date and time | V, 120 and F12 |
| RET-18 | The request becomes Returned to pharmacy | V, 123 |
| RET-19 | The return is in the delivery history | V, 122 |
| RET-20 | Stock does not change | M, INV-17 |
| RET-21 | A returned delivery can be rescheduled | V, 122 |

**Access and history**

| ID | Requirement | Basis |
| --- | --- | --- |
| RET-22 | The server checks the permission on each endpoint. Riders are refused | N |
| RET-23 | No medicines, address, contact number or NHS number in any answer | N |
| RET-24 | A return is confirmed once. A second try is refused | N |
| RET-25 | Returns are never deleted, and a confirmation is never changed | N |
| RET-26 | One failed attempt has one return at most | N |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading | Packages that riders bring back. Staff confirm each one when it is at the pharmacy. | V |
| Nothing found | No returns found / Check the spelling, or clear the filters. | V |
| No returns at all | No returns / Packages appear here when staff choose Return to pharmacy for a failed delivery. | N |
| Not confirmed | Not confirmed yet. / Confirm when the package is at the pharmacy. | V |
| Confirm, not ticked | The return is not confirmed / Tick the box when you have the package. | V |
| Confirmed | PK-2004 is back at the pharmacy / The return is saved in the delivery history. | V |
| Confirmed already | This return is already confirmed by Ella Brooks. | N |
| NHS number | Remove the NHS number. | N, as deliveries |

## Acceptance tests

| Do this | Expect | RET |
| --- | --- | --- |
| Start a return for a failed delivery | It is in Waiting to confirm, and the request is still Failed | 09 |
| Confirm with the tick | Returned, with the signed-in person and the server's time. The order is still Failed, and the stock is the same | 17, 18, 20 |
| Confirm without the tick, with `false`, `"0"`, and an array | 422, nothing saved | 16 |
| Send `confirmed_by`, `confirmed_at`, `brought_back_at` or `status` | Ignored | 17 |
| Confirm before the rider recorded it | Saved. "Returned on" stays empty | 15 |
| Confirm twice, and by two staff at the same moment, on MySQL | One confirmation. The other gets 409 | 24 |
| Confirm a return that does not exist, and an ID that is not a UUID | 404 | 22 |
| A comment with an NHS number, with `<script>`, and with 251 characters | Refused. Saved and shown as text. Refused | 14 |
| Start a return twice | One return, 409 | 26 |
| The rider records it after staff confirmed | 409, nothing changed | 24 |
| Another rider records it | 404 | 22 |
| A return that waits since 40 days | Shown with "Last 30 days" | 05 |
| Reschedule after the confirmation | Works, and the return keeps its confirmation | 21, 25 |
| Fail again after that, and return again | Two returns of the same package, each with its own person | 26 |
| 25 returns on a page | The number of queries does not grow with the rows | 06 |
| Look at every answer | No medicines, address, contact number or NHS number | 23 |
| Each endpoint as a guest, as a rider with a session and with a token, and as staff without the permission | 401 or 403 | 22 |
