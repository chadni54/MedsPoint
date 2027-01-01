# Requirements

The SET IDs were made for this skill.

Basis: **V** in the wireframes "Users, roles, settings and activity logs". **S** in the SRS behind `patients-module` or `gp-requests-module`. **M** needed by another module. **N** proposed here and needs approval.

## Permissions

| Code | Allows here | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `settings.manage` (exists) | The Settings page, and every change on it | yes | never | never | never |
| `patients.view` (exists) | Read the surgeries for a form or filter, not change them | yes | yes | yes | never |

## Form fields

**GP surgery (173)**

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Surgery name | yes | up to 150 characters, spaces tidied | Enter the surgery name. |
| GP name | yes | up to 120 characters | Enter the GP name. |
| GP email address | yes (open point B1) | valid, up to 254 characters, nhs.net, saved in lower case | Enter a valid email address. / Enter an nhs.net address. Patient details can only be sent there. |
| Status | yes | Active or Inactive. Starts as Active | |

**SMS and email (176)**

| Message | When it is sent | SMS | Email | Starts with |
| --- | --- | --- | --- | --- |
| Delivery booked | The delivery has a date | yes | yes | both |
| Out for delivery | The rider has the package | yes | yes | both |
| Delivered | The package is delivered | yes | yes | both |
| New delivery date | A failed delivery has a new date | yes | yes | both |
| Reminder to order | The medicine ends soon | dash | yes | email |

## Requirements

**GP surgeries**

| ID | Requirement | Basis |
| --- | --- | --- |
| SET-01 | The Settings page opens on GP surgeries. The tab shows their number | V, 172 |
| SET-02 | The list shows surgery, GP name, GP email address and status, with Edit | V, 172 |
| SET-03 | By name. Inactive ones are shown too | V, 172; built |
| SET-04 | Add a surgery with its GP in one form. Both are saved, or neither | V, 173; transaction N |
| SET-05 | Edit a surgery and its GP | V, 173 |
| SET-06 | Missing fields are marked, a box says that it is not saved, and typed values stay | V, 174 |
| SET-07 | After saving, the list opens with a message. Staff can choose the surgery at once | V, 175 |
| SET-08 | Only nhs.net addresses | S, GP requests |
| SET-09 | A surgery can have several GPs. Each can be added, edited and made inactive | S; not drawn, open point B2 |
| SET-10 | An inactive surgery or GP cannot be chosen. Patients who have it keep it | S; built |
| SET-11 | Surgeries and GPs are never deleted | N |
| SET-12 | The same surgery twice: a message, not a second row | N, open point B5 |
| SET-13 | Two people editing the same surgery: the second gets a message | N |
| SET-14 | Each change is recorded with the person, time, and old and new value, in the same transaction | M, screen 180; built |

**SMS and email**

| ID | Requirement | Basis |
| --- | --- | --- |
| SET-15 | One row for each message, with a box for SMS and for email | V, 176 |
| SET-16 | The reminder has no SMS: a dash, refused by the server too | V, 176; `reminders-module` |
| SET-17 | Save settings saves all rows together and says so | V, 177 |
| SET-18 | SMS goes first. If it fails or there is no mobile number, an email goes | V, 176 |
| SET-19 | With only one box ticked, only that channel is tried | N |
| SET-20 | With both boxes empty nothing is sent. The page asks before saving | N |
| SET-21 | No mobile number and no email address: nothing is sent, and staff can see it at the delivery | N |
| SET-22 | A change is used from the next message, also for messages that are already planned | V, 177 |
| SET-23 | A patient who refused messages gets none, whatever the boxes say | M |
| SET-24 | A row is shown only when its message is built, and the SMS column only with a provider | N: a switch without effect misleads |
| SET-25 | Two people saving: the second gets a message | N |
| SET-26 | Each change is recorded as in SET-14 | M |

**Access**

| ID | Requirement | Basis |
| --- | --- | --- |
| SET-27 | Only an Administrator sees Settings in the menu. The server checks the permission on each endpoint | V, F20 |
| SET-28 | No key, password or host of a provider in any answer. At most "SMS is set up" or "not set up" | N |
| SET-29 | Links from Settings to the reminder and forecast settings, for people who may open them | V, F20 names them; link N |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Under the heading | Lists and rules that all staff use. | V |
| Under GP surgery | Staff choose the surgery and GP when they add a patient or a GP request. | V |
| Not saved | The GP surgery is not saved / Complete the marked fields. | V |
| Saved | Sample Park Surgery is saved / Staff can choose it for patients and GP requests. | V |
| Saved as inactive | Sample Park Surgery is saved / Staff cannot choose it any more. | N |
| No surgeries | No GP surgeries yet | built |
| Below the messages | Medspoint sends an SMS first. If the SMS fails or there is no mobile number, it sends an email. Reminders go by email only for now. | V |
| Settings saved | SMS and email settings are saved / They are used from the next message. | V |
| Both boxes empty | Patients will not get the message "Delivered". Save anyway? | N |
| Changed meanwhile | These settings were changed by someone else. Reload the page to see the latest ones. | N |

## Acceptance tests

| Do this | Expect | SET |
| --- | --- | --- |
| Add a surgery with a GP | Both saved, both can be chosen on the patient form | 04, 07 |
| Add a surgery without a GP name | 422, and no surgery is saved | 04, 06 |
| `a@example.com`, `a@fakenhs.net`, `a@nhs.net.evil.com`, `a@nhs.net` with a line break and a second address | Refused each time | 08 |
| Edit the address of a surgery | The history has the old and new one, and the person. Requests already sent keep theirs | 14 |
| Edit a surgery with three GPs through the form | The other two are unchanged | 09 |
| Edit a GP through another surgery's ID | 404 | 09 |
| Make a surgery inactive that a patient has | The patient keeps it. It cannot be chosen for another | 10 |
| A surgery name with `<script>` | Saved and shown as text, also in the email to the GP | 06 |
| Tick SMS for the reminder in a request made by hand | 422, nothing saved | 16 |
| An unknown message or channel, or a missing row | 422, nothing saved | 17 |
| Switch "Delivered" off while its message waits in the queue | It is not sent | 22 |
| SMS on, no mobile number | One email | 18 |
| SMS fails, email on | One email. The try with SMS is in the history | 18 |
| SMS works, both on | No email | 18 |
| SMS times out, and the provider sent it after all | One message at most on each channel, and no endless tries | 18 |
| A patient who refused reminders, with the box ticked | Nothing is sent | 23 |
| Save twice from the same version | The second gets 409 | 25 |
| Look at every answer and the log | No key, password, host or mobile number | 28 |
| Each endpoint that writes as a guest, a rider, pharmacy staff and a dispatcher | 401 or 403 | 27 |
| Pharmacy staff read the surgeries for a form | 200 | 27 |
