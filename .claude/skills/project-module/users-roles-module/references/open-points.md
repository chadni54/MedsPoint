# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | Where does the code go? | Accounts are in the domain Authentication | A new domain `Users` that uses its repositories, as Riders does | 1 Jan 2027: built |
| A2 | "Inactive since", and two people editing | No column for either | `status_changed_at` and `version` in `users` | 1 Jan 2027: built |
| A3 | The wireframes have no screen for choosing the first password | F15 points to screen 04, which is the reset page | The same page with its own endpoint, purpose and words | 1 Jan 2027: built |

## B. Gaps and contradictions

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | **Status of a new user.** 133 and 135 show Active at once. SRS 01 and the code have `invited` until a password is chosen | Keep `invited`, and show a badge "Invited". With Active, nobody sees that a person never opened the link, and an account without a password would count as an active Administrator. **Ask the user** | 1 Jan 2027: built as suggested, not confirmed by the user or client |
| B2 | **What a dispatcher can use.** 139 says "Delivery modules, riders and reports". In the code a dispatcher also has patients, reminders, GP requests, orders and looks at inventory | Change nothing by migration. Once the grid works, the Administrator can. `auth-module` C1 asks the same. Delivery forms read orders, so test the dispatcher's pages first. **Ask the client** | 1 Jan 2027: nothing changed |
| B3 | Make active on 138 looks like one click. SRS 01 sends a new invite, and the user chooses a new password | As the SRS: after a long time the old password may be known to others. Show that in a question first | 1 Jan 2027: built as suggested, not confirmed by the user or client |
| B4 | **Add and Edit are separate boxes, but most modules have one code for both** | Two choices. **(a)** Keep the codes. Add and Edit change together, and the page says so. **(b)** New codes such as `patients.add`, and other routes in eight modules. Start with (a). **Ask the user** | 1 Jan 2027: built as (a), not confirmed by the user or client |
| B5 | **Delivery rows share `deliveries.view` and `deliveries.edit`**: requests and lists, schedule, failed deliveries and returns, and history. Schedule and riders has no code for View | New codes `schedule.view`, `failed_deliveries.view`, `failed_deliveries.edit`, `delivery_history.view` and `riders.view`, given to the roles that have the old ones. Until then, one row "Deliveries". **Ask the user** | 1 Jan 2027: one row "Packages and deliveries", no new codes. built as suggested, not confirmed by the user or client |
| B6 | 12 codes have no box: the four for administrators, and eight others. Those include the full NHS number, import, dispensing and the GP's decision | Leave them as they are, show them as text below the grid, and ask the client which ones need a box. The full NHS number should have one | 1 Jan 2027: built as suggested, not confirmed by the user or client |
| B7 | 139 has Edit for Administrator. Without limits, an Administrator can lock everybody out | The four administrator codes are fixed (USR-37) | 1 Jan 2027: built |
| B8 | Reports and Notifications are in the grid and in "What this role can use", but are not built | Leave them out until they exist | 1 Jan 2027: left out |
| B9 | Do the numbers on 139 and 141 include inactive users? | Yes, as drawn: two dispatchers, one inactive | 1 Jan 2027: built |
| B10 | Can an Administrator edit an inactive user? 138 has no Edit | No. Make them active first. Show status on 136 only for active users | 1 Jan 2027: built as suggested, not confirmed by the user or client |
| B11 | May an Administrator change their own email address or role here? | Yes, except the last one (USR-27). Ask first | 1 Jan 2027: built as suggested, not confirmed by the user or client |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Must Administrators use a second step at sign in? They can now give access to all patient data | No, as `auth-module` C3. Recommend yes before go-live | |
| C2 | Should an Administrator type their password again before changing a role or permissions? | No. It would stop a person at an open, unlocked computer | |
| C3 | Should other Administrators get an email when an Administrator is added? | No | |
| C4 | How long may an unused account stay active? | No limit. The list could show the last sign in | |

## D. Security findings in the code today

Found on 1 January 2027 while this skill was written, by reading the code. Nothing was changed. Ask before fixing.

| # | Level | Finding | Where | Fix | Decision |
| --- | --- | --- | --- | --- | --- |
| D1 | LOW | `User` has no guard against deleting. 23 other models have one. Foreign keys stop it only for users with past work | `backend/app/Models/User.php` | The same `deleting` guard | 1 Jan 2027: fixed |
| D2 | LOW | There is no way to remove a sign in block. Anybody who knows the address of the only Administrator can keep it blocked with 5 wrong passwords every 15 minutes. A password reset ends a block | `AuthenticationService::countFailure()` | USR-24, and a second Administrator | 1 Jan 2027: fixed, button "Remove the block" |
| D3 | LOW | Permissions in the website are as old as the last page load. The server is right, but the menu shows too much | `frontend/src/modules/authentication/stores/auth.js` | Read `/auth/me` again after a 403 | 1 Jan 2027: fixed |

Checked and found sound: 118 API routes, and each one outside sign in, own account and health has a session check and a permission code. Role, status and password cannot be mass assigned. Permissions are read from the database on each request. Reset tokens are stored as hashes and are not in the queue.
