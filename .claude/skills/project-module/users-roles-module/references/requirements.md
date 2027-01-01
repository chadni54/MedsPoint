# Requirements

The USR IDs were made for this skill. AUTH IDs are in `auth-module`.

Basis: **V** in the wireframes "Users, roles, settings and activity logs". **S** in SRS 01. **M** needed by another module. **N** proposed here and needs approval.

## Permissions

| Code | Allows here | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `users.manage` (exists) | The Users tab, add, edit, mark inactive and active, send the invite again, remove a sign in block | yes | never | never | never |
| `permissions.manage` (exists) | The tab Roles and permissions, and the grid | yes | never | never | never |

## Status

| Saved | Badge | Can sign in | Buttons on the page |
| --- | --- | --- | --- |
| `invited` | Invited (N, open point B1) | no, only open the invite link | Send the link again, Mark inactive, Edit user |
| `active` | Active | yes | Mark inactive, Edit user |
| `inactive` | Inactive | no | Make active |

A sign in block is separate: the user stays Active.

## Form fields

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Staff name | yes | up to 120 characters, spaces tidied | Enter the name. |
| Email address | yes | valid, up to 254 characters, saved in lower case, unique across staff and riders | Enter a full email address. / A user with this email already exists. |
| Role | yes | `administrator`, `pharmacy_staff` or `dispatcher` | Choose a role. |
| Account status | edit only | `active` or `inactive`. On Add it is shown and never read from the request | Choose a status. |

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| USR-01 | The list shows staff name, email address, role and status, with View | V, 131 |
| USR-02 | Riders are not in the list and not in its count | V, 131 and 133: "Riders are added in Riders" |
| USR-03 | The tab shows the number of all staff users, inactive ones included. Filters do not change it | V, 131 and 132 |
| USR-04 | Search by name or email address. Filter by role and status | V, 131; AUTH-40 |
| USR-05 | 25 on a page, loaded by the server, by name. Active and invited before inactive | N |
| USR-06 | Nothing found: a text and "Clear filters" | V, 132 |

**Add**

| ID | Requirement | Basis |
| --- | --- | --- |
| USR-07 | Add a user with name, email address and role | V, 133; AUTH-26 |
| USR-08 | Missing or wrong fields are marked, a box says that the user is not saved, and typed values stay | V, 134 |
| USR-09 | The email address is unique, whatever the letter case | S, AUTH-28 |
| USR-10 | After saving, the page of the user opens and says that the email is sent | V, 135 |
| USR-11 | The user gets an email with a link to choose a password. It works once, for 72 hours | V, 133; S, AUTH-27 |
| USR-12 | Choosing the password makes the account active, and the user signs in with it | V, F15; S |
| USR-13 | The link can be sent again. The old one stops working | S, AUTH-38 |
| USR-14 | If the email could not be sent, the user stays saved, and the link can be sent again | N |

**One user**

| ID | Requirement | Basis |
| --- | --- | --- |
| USR-15 | The page shows name, status, role, date added, who added them, and email address | V, 135a |
| USR-16 | "What this role can use" comes from the permissions of the role, not from fixed text | V, 135a; rule N |
| USR-17 | For an inactive user it says that they can use nothing | V, 138 |
| USR-18 | An inactive user shows since when | V, 138 |
| USR-19 | The first Administrator has nobody in "added by". Leave that part out | N |

**Edit**

| ID | Requirement | Basis |
| --- | --- | --- |
| USR-20 | Change name, email address, role and account status | V, 136 |
| USR-21 | A new role works from the user's next request | S, AUTH-32 |
| USR-22 | A new email address cancels open links, ends the sessions, and both addresses get an email | S, AUTH-41; sessions N |
| USR-23 | Two people editing the same user: the second gets a message | N |
| USR-24 | An Administrator can remove a sign in block early | S, AUTH-39 |

**Inactive and active**

| ID | Requirement | Basis |
| --- | --- | --- |
| USR-25 | Mark inactive asks first | V, 137 |
| USR-26 | It ends all sessions at once and cancels open links. Past work stays | V, 137; S, AUTH-29 |
| USR-27 | The last active Administrator stays active and an Administrator | S, AUTH-30 |
| USR-28 | Make active sends a new link. The user chooses a new password | S; open point B3 |
| USR-29 | Users are never deleted | V, 137 |

**Roles and permissions**

| ID | Requirement | Basis |
| --- | --- | --- |
| USR-30 | The tab lists the four roles with the number of users and what each can use | V, 139 |
| USR-31 | The Delivery rider role has no Edit. It has no permission codes | V, 139; S |
| USR-32 | The grid has one row for each module, with View, Add, Edit and Export. A dash where an action does not exist | V, 140 |
| USR-33 | Saving works for every user with the role, and says how many | V, 141 |
| USR-34 | Add, Edit and Export need View | N |
| USR-35 | Modules that are not built have no row | N |
| USR-36 | Codes that the grid does not show are never changed by it | N: safety |
| USR-37 | The four codes for administrators cannot be given or taken. The page for Administrator shows them as fixed | N: safety |
| USR-38 | Two people changing the same role: the second gets a message | N |

**Access and history**

| ID | Requirement | Basis |
| --- | --- | --- |
| USR-39 | The server checks the permission on each endpoint. The ID of a rider looks like one that does not exist | N |
| USR-40 | Each change is recorded with the person, time, and old and new value, in the same transaction | M, screen 180 |
| USR-41 | No password, hash, link or token in any answer, log or history | S |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading | Staff who can log in to the admin panel, and what each role can do. | V |
| Nothing found | No users found / Check the spelling, or clear the filters. | V |
| Under Add user | For staff who work in the admin panel. Riders are added in Riders. | V |
| Below the fields, add | The user gets an email with a link to choose a password. The role decides what the user can use. | V |
| Below the fields, edit | The role decides which modules and actions the user can use. | V |
| Not saved | The user is not saved / Complete the marked fields. | V |
| Added | Tom Reeves is added / An email with a link to choose a password is sent to tom.reeves@example.com. | V |
| Mark inactive | Mark this user inactive? / The user cannot log in any more. Their past work stays in the records. You can make the user active again later. | V |
| Inactive, role card | Nothing. An inactive user cannot log in. | V |
| Under a role | Choose the modules and actions. The change applies to every user with this role. | V |
| Permissions saved | Permissions are saved for Pharmacy staff / The change applies to 2 users. | V |
| Last Administrator | This is the only active Administrator. Make another user an Administrator first. | N |
| Changed meanwhile | This user was changed by someone else. Reload the page to see the latest details. | N, as riders |

## Acceptance tests

| Do this | Expect | USR |
| --- | --- | --- |
| Add a user, open the link, choose a password, sign in | `invited`, then `active`, and the menu of that role | 07, 11, 12 |
| Open the invite link twice, after 72 hours, and after sending a new one | Refused each time | 11, 13 |
| Use an invite token as a reset token, and the other way round | Refused. The account does not change | 11 |
| Forgot password for an invited user | The usual answer, no email | 11 |
| Look in `jobs`, the log, `auth_events` and every answer after an invite | No token and no link | 41 |
| Add `TOM@example.com` when `tom@example.com` is a user, or a rider | 422 on the email field | 09 |
| Send `status`, `password`, `created_by`, `is_admin` or `permissions` when adding | Ignored | 07 |
| Send `delivery_rider`, an unknown role, or an array as the role | 422 | 07 |
| Open, edit or deactivate the ID of a rider | 404 | 39 |
| Mark a signed-in user inactive | Their next request gets 401, and an open link stops working | 26 |
| The only Administrator marks themselves inactive, and changes their own role | 409, nothing changed | 27 |
| Two Administrators deactivate each other at the same moment, on MySQL | One works. The other gets 409 | 27 |
| Change the email address | Old links are refused, sessions end, both addresses get an email | 22 |
| Save two edits from the same version | The second gets 409 | 23 |
| Take Export from Pharmacy staff | The next export gets 403. `patients.view_nhs_number` and `orders.dispense` are still there | 33, 36 |
| Send an unknown row, an unknown action, or a dash as ticked | 422, nothing changed | 32 |
| Send Edit without View | 422 | 34 |
| Try to give `users.manage` to Dispatcher, or take it from Administrator | Refused | 37 |
| Save permissions for `delivery_rider` | 404 | 31 |
| Compare the grid with the `permissions` table | Each code has a box, or is in the list of hidden codes | 36 |
| 25 users on a page | The number of queries does not grow with the rows | 05 |
| Each endpoint as a guest, a rider with a session and with a token, pharmacy staff and a dispatcher | 401 or 403 | 39 |
