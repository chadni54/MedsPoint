# Requirements

From SRS 01, "Authentication and user types", 30 December 2026.

Basis: **A** agreed, or shown in the V2 wireframes. **P** written in proposal V1.1. **N** proposed in the SRS and needs approval. **A/N** the feature is agreed but the numbers or steps are not. **P/N** the same, with the feature from the proposal.

## Contents

- Admin panel sign in
- Forgot and reset password
- My account
- Rider app
- User management
- Sessions, limits and logs
- Access and permission codes
- Account status
- Messages
- Emails
- Security and quality
- Acceptance tests

## Admin panel sign in

| ID | Requirement | Basis |
| --- | --- | --- |
| AUTH-01 | Sign in with email and password. Both required, email in a valid format | A |
| AUTH-02 | Show / Hide control on the password | A |
| AUTH-03 | Correct sign in opens the Dashboard with the menu for that user type | A |
| AUTH-04 | Wrong details show one message that never says which is wrong | A |
| AUTH-05 | Inactive users, riders and unknown emails get the AUTH-04 message | N |
| AUTH-06 | 5 wrong tries in a row block that account for 15 minutes. Same message on screen | N |
| AUTH-07 | "Remember me" keeps the user signed in on that browser for up to 7 days. Without it, the session ends after 30 minutes with no activity | A/N |
| AUTH-08 | Logout ends the session on the server and opens Login | A |

## Forgot and reset password

| ID | Requirement | Basis |
| --- | --- | --- |
| AUTH-09 | The user enters their email and asks for a reset link | A |
| AUTH-10 | The screen always gives the same answer, even with no account | A |
| AUTH-11 | The link works once and for 60 minutes. A new link cancels the old one | N |
| AUTH-12 | "Resend link" once a minute, up to 5 times an hour | A/N |
| AUTH-13 | New password typed twice. Must match, meet the length rule and differ from the current password | A |
| AUTH-14 | After a reset, all other sessions end and the user signs in with the new password | N |
| AUTH-15 | An expired or used link shows a message with a button to request a new one | N |

## My account

| ID | Requirement | Basis |
| --- | --- | --- |
| AUTH-16 | Account menu: name, email, user type, My profile, Change password, Logout | A |
| AUTH-17 | A user can edit their own name and phone. Only an Administrator changes email and user type | N |
| AUTH-18 | Change password asks for the current password, then the new one twice | N |

## Rider app

| ID | Requirement | Basis |
| --- | --- | --- |
| AUTH-19 | Sign in with rider ID and PIN | P |
| AUTH-20 | PIN is 6 digits. Simple PINs such as 123456 or 111111 are refused | N |
| AUTH-21 | 5 wrong tries lock the PIN until staff reset it | A |
| AUTH-22 | Staff reset the PIN from the Riders page. The rider gets a temporary PIN and must choose a new one at the next sign in | A/N |
| AUTH-23 | Staff can never see a rider's current PIN | N |
| AUTH-24 | An inactive rider cannot sign in | P/N |
| AUTH-25 | Rider profile shows name, rider ID, contact number and rider type, with Logout | P |
| AUTH-34 | Staff add a rider with name, contact number, rider type and status. The system creates the rider ID and a temporary PIN, shown once | P/N |
| AUTH-35 | A rider stays signed in for up to 12 hours. After 5 minutes in the background, the app asks for the PIN again | N |

## User management

Administrators only. Riders are added from the Riders page.

| ID | Requirement | Basis |
| --- | --- | --- |
| AUTH-26 | Add a staff user with name, email, user type and account status | P |
| AUTH-27 | A new user gets an email link to set their password. Works once, for 72 hours. The Administrator never sets or sees the password | N |
| AUTH-28 | Email is unique across all users, whatever the letter case | N |
| AUTH-29 | Users are marked inactive, not deleted. This ends their sessions at once | N |
| AUTH-30 | The last active Administrator cannot be made inactive or changed to another type | N |
| AUTH-31 | An Administrator sets which modules and actions each user type can use | P |
| AUTH-32 | A changed user type applies from the user's next request | N |
| AUTH-33 | The first Administrator is created during installation, not from a screen | N |
| AUTH-38 | An Administrator can send a new invite link. The old one stops working | N |
| AUTH-39 | An Administrator can remove a sign in block early. A password reset also removes it | N |
| AUTH-40 | Search users by name or email. Filter by user type and status | N |

## Sessions, limits and logs

| ID | Requirement | Basis |
| --- | --- | --- |
| AUTH-36 | After 20 failed sign ins from one network address in 15 minutes, refuse more from it for 15 minutes | N |
| AUTH-37 | When a session ends, Login shows a message, and the user returns to the same page after signing in | N |
| AUTH-41 | A changed password or email address sends the user an email. For a new address, the old one gets it too | N |
| AUTH-42 | Activity logs show date and time, user, event and who did it, newest first. Filters: user, event, dates | P/N |

## Access and permission codes

| Code | Allows | Admin | Pharmacy | Dispatcher |
| --- | --- | --- | --- | --- |
| `users.manage` | Add, edit and change status of staff users | yes | no | no |
| `permissions.manage` | Change what each user type can do | yes | no | no |
| `settings.manage` | Change settings, including GP surgeries | yes | no | no |
| `activity_logs.view` | Open Activity logs | yes | no | no |
| `riders.manage` | Add and edit riders | yes | yes | yes |
| `riders.reset_pin` | Reset a rider's PIN | yes | yes | yes |
| `patients.view` | Open the patient list and records | yes | yes | yes* |
| `patients.edit` | Add and edit patients and addresses | yes | yes | yes* |
| `patients.change_status` | Mark a patient inactive or active | yes | yes | yes* |
| `patients.link` | Link duplicate records | yes | yes | yes* |
| `patients.view_nhs_number` | See the full NHS number | yes | yes | no* |
| `patients.export` | Export patients | yes | yes | no* |
| `patients.import` | Import patients from a file | yes | no | no |

\* until the client confirms.

All staff open the Dashboard, My account, Pharmacy (dispatcher: until confirmed), Delivery, Riders, Reports and Notifications. Users & roles, Settings and Activity logs are for Administrators. Riders see only their own deliveries, dashboard and profile, and never an NHS number.

## Account status

| From | To | Cause | Can sign in |
| --- | --- | --- | --- |
| new | `invited` | Administrator adds a staff user | no |
| `invited` | `active` | User sets a password from the invite link | yes |
| new | `active` | Staff add a rider with a temporary PIN | yes, then must choose a PIN |
| `invited`, `active` | `inactive` | Administrator deactivates a staff user, or staff deactivate a rider | no, all sessions end |
| `inactive` | `invited` | Administrator reactivates a staff user; new invite sent | no |
| `inactive` | `active` | Staff reactivate a rider with a new temporary PIN | yes, then must choose a PIN |

A sign in block or PIN lock is separate. A blocked user is still `active`.

## Messages

Use these exact words. The first two are in the wireframes, the rest are proposed.

| When | Message |
| --- | --- |
| Wrong details, unknown or inactive user, blocked account | Email or password is incorrect. Please try again. |
| Reset link requested | If an account exists for [the email typed], we have sent a password reset link to it. |
| Email empty or badly formed | Enter a valid email address. |
| Password empty | Enter your password. |
| New passwords differ | The passwords do not match. |
| New password too short | Use at least 8 characters. |
| New password same as the old one | Choose a password you have not used before. |
| New password on the leaked list | This password is too common. Choose a different one. |
| Link expired or used | This link no longer works. Request a new one. |
| Session ended | You have been signed out. Please log in again. |
| No permission | You do not have access to this page. |
| Wrong rider ID or PIN | Rider ID or PIN is incorrect. Please try again. |
| PIN locked | Your PIN is locked. Please contact the pharmacy. |
| Email already used, when adding a user | A user with this email already exists. |

## Emails

None ever contains a password or PIN.

| Email | To | Must contain |
| --- | --- | --- |
| Invite | new staff user | name, link to set a password, when it expires |
| Password reset | staff user | link, when it expires, what to do if they did not ask |
| Password changed | staff user | date and time, who to contact if it was not them |
| Email changed | old and new address | date and time, who to contact if it was not them |

## Security and quality

- Argon2id with at least 19 MiB memory and 2 iterations.
- Refuse known leaked passwords. Do not force symbols or capital letters.
- HTTPS everywhere. Web session cookies Secure and HttpOnly. CSRF protection on web requests that change data.
- The rider API never returns medicines, prescriptions or NHS numbers.
- WCAG 2.2 AA: keyboard use, labels on all fields, errors not shown by colour alone.
- Latest two versions of Chrome, Edge, Firefox and Safari, 1280 px wide or more.
- 95% of requests within 1 second with 50 people at once.
- Activity logs kept for 12 months. Times stored in UTC, shown in UK time.

## Acceptance tests

| Test | Expected | Covers |
| --- | --- | --- |
| Pharmacy staff sign in correctly | Dashboard opens, without Users & roles, Settings or Activity logs in the menu | 01, 03 |
| Pharmacy staff call `/users` directly | 403 | 31 |
| Wrong password, then unknown email | Same message both times | 04, 05 |
| Six wrong passwords, then the correct one | Still blocked, for 15 minutes | 06 |
| Reset link opened a second time | Expired link message with a button for a new one | 11, 15 |
| Two different new passwords | Error, password not changed | 13 |
| Rider enters a wrong PIN 5 times | Locked until a staff reset | 21, 22 |
| Rider tries web login; staff try the rider app | Both refused | 05, 19 |
| Administrator deactivates a signed-in user | Their next action sends them to Login | 29 |
| The only Administrator deactivates themselves | Refused with a reason | 30 |
| Reset for an unknown email | Same message as a known one, no email sent | 10 |
| Second reset link requested, first one opened | First no longer works | 11 |
| Password reset while signed in elsewhere | The other browser is signed out | 14 |
| New password on the leaked list | Refused with a message | Security |
| New user sets a password from the invite | `invited` becomes `active`, sign in works | 27 |
| Add a user whose email exists in other letter case | Refused | 28 |
| Signed-in Administrator changed to Dispatcher | Users & roles refused on the next request | 32 |
| Dispatcher exports patients | 403 | Permissions |
| Rider signs in with a temporary PIN | Must choose a new PIN before seeing any job | 22 |
| Rider chooses 123456 | Refused | 20 |
| Rider deactivated while signed in | Next action signs them out | 24, 29 |
| Session ends while a page is open | Login shows a message, then returns to that page | 37 |
| Staff reset a PIN | Activity log shows rider, staff member and time, not the PIN | 23, 42 |
