# Requirements

The LOG IDs were made for this skill.

Basis: **V** in the wireframes "Users, roles, settings and activity logs". **S** in SRS 01. **M** needed by another module. **N** proposed here and needs approval.

## Permissions

| Code | Allows here | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `activity_logs.view` (exists) | The list and the page of an entry | yes | never | never | never |

Nothing allows changing or deleting.

## Filters

| Filter | Choices | At first |
| --- | --- | --- |
| Search | User name or record, up to 120 characters | empty |
| User | Staff and riders, inactive ones too, and Medspoint (N) | All |
| Module | The modules in data-and-api.md | All |
| Action | The actions of the chosen module, or of all | All |
| Date | Today, last 7 days, last 30 days, last 12 months (N) | Last 7 days (V) |

## Requirements

**Saving**

| ID | Requirement | Basis |
| --- | --- | --- |
| LOG-01 | Each change that staff or riders make is saved with date, time, user, role, module, action and record | V, F21 |
| LOG-02 | The entry and the change are saved together, or not at all | N |
| LOG-03 | One action makes one entry | N |
| LOG-04 | The role, and the names of the user and record, are those of that moment | V, 178 shows a role; rule N |
| LOG-05 | Changed fields are saved with the value before and after | V, 180 |
| LOG-06 | Only values of listed fields are saved. For others the entry says "Changed" | N: patient data |
| LOG-07 | Sign in, sign out, failed sign in, block, and changes of a password are saved in the module Account | V, 178 "Logged in"; S |
| LOG-08 | Exporting and importing patients is saved, with the number of rows | M |
| LOG-09 | What Medspoint does alone, such as sending a reminder, has no user | N |
| LOG-10 | Opening or reading a record is not saved | N, open point C2 |

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| LOG-11 | The list shows date and time, user, role, module, action taken and record, with View | V, 178 |
| LOG-12 | Newest first. Entries of the same second keep their order | V, F21; second part N |
| LOG-13 | Search by user or record | V, 178 |
| LOG-14 | Filter by user, module, action and date. The last 7 days at first | V, 178 |
| LOG-15 | 25 on a page, loaded by the server, with the total | V, 178 "6 of 214"; number N |
| LOG-16 | Without a record, such as a sign in, the list shows a dash | V, 178 |
| LOG-17 | Nothing found: a text and "Clear filters" | V, 179 |
| LOG-18 | Times are in UK time. "Last 7 days" counts UK days | S |

**One entry**

| ID | Requirement | Basis |
| --- | --- | --- |
| LOG-19 | The page shows who and when, and the record with its module and action | V, 180 |
| LOG-20 | A table shows each changed field before and after | V, 180 |
| LOG-21 | Without changed fields the table is not shown | N |
| LOG-22 | The record is a link, for people who may open it | N |

**Access and keeping**

| ID | Requirement | Basis |
| --- | --- | --- |
| LOG-23 | Entries cannot be changed or deleted by anybody in Medspoint | V, 178 |
| LOG-24 | The server checks the permission on each endpoint | N |
| LOG-25 | No password, PIN, token, full NHS number, medicine or message text in any entry or answer | N |
| LOG-26 | Entries are kept for 12 months | S; how they are removed is open point B2 |
| LOG-27 | A test finds actions that save no entry | N |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading | Who did what, and when. Entries cannot be changed or deleted. | V |
| Nothing found | No activity found / Check the spelling, or clear the filters. | V |
| Value not stored | Changed | N |
| Empty value | (empty) | N, as patients |
| Failed sign in, unknown email | Unknown user | N: never the typed address |

## Acceptance tests

| Do this | Expect | LOG |
| --- | --- | --- |
| Do one action of each kind in the map | One entry each, with the right module, action, record and role | 01, 03 |
| Confirm a return, reschedule a failed delivery, add a delivery to a list | One entry each, although two or three events are saved | 03 |
| Make the change fail after the entry was written | Neither is saved | 02 |
| Change a user's role, then look at their old entries | The old role is still there | 04 |
| Change a role from Pharmacy staff to Dispatcher | Role, Pharmacy staff, Dispatcher, as on 180 | 05, 20 |
| Edit a patient's NHS number, name and address | The entry has PT-1001 and three field names with "Changed". The values are nowhere in the table | 06, 25 |
| Save an order, a GP request and a reset of a PIN, then search the table for the medicine, the message and the PIN | Nothing | 25 |
| Sign in with an unknown address | "Unknown user". The address is not saved | 07 |
| A reminder that the scheduler sends | User Medspoint, no role | 09 |
| `update()` and `delete()` on an entry, and PUT, PATCH and DELETE on its address | Refused. 404 or 405 | 23 |
| Two entries in the same second, over two pages | Each is shown once | 12 |
| An action at 00:30 UK time in summer | It counts for that UK day | 18 |
| Search for `%`, `_` and `'` | They are ordinary characters | 13 |
| An array as a filter, an unknown module, page 0, 10,000 characters | 422, never 500 | 14 |
| A record name with `<script>` | Shown as text | 19 |
| Each endpoint as a guest, a rider, pharmacy staff and a dispatcher | 401 or 403 | 24 |
| 25 entries on a page | The number of queries does not grow with the rows | 15 |
| 500,000 entries, each filter, on MySQL in a separate database | Uses an index, below a second | 15 |
| Compare the routes that write with the map | Each has an action, or is in a list of exceptions with the reason | 27 |
