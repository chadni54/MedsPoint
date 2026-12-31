# Requirements

From SRS 03, "GP requests", 30 December 2026.

Basis: **A** agreed, answered by the client, or shown in the V2 wireframes. **A30** answered on 30 December 2026. **P** written in proposal V1.1. **N** proposed in the SRS and needs approval. **A/N** the feature is agreed but part of it is not.

## Contents

- Permissions
- Statuses
- Grouping by end date
- Request fields
- Request lists
- Create a request
- Check and send
- Request details
- Synchronisation
- Record the GP decision
- Messages
- Email to the GP
- Privacy
- Acceptance tests

## Permissions

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `gp_requests.view` | View requests | yes | yes | yes* | never |
| `gp_requests.edit` | Create, edit and send | yes | yes | yes* | never |
| `gp_requests.decide` | Record the GP decision | yes | yes | yes* | never |

\* until the client confirms. A dispatcher sees only the last 4 digits of the NHS number, but the GP still receives the full number.

## Statuses

| Code | Label | Meaning | Next action for staff |
| --- | --- | --- | --- |
| `pending` | Pending | Not sent yet | Review and send |
| `sent` | Sent | Waiting for the GP | Record decision |
| `email_failed` | Email failed | The email did not reach the GP | Send again |
| `approved` | Approved | Every medicine approved | Enter order |
| `partly_approved` | Partly approved | Some approved, some rejected | Enter order, and tell the patient |
| `rejected` | Rejected | Every medicine rejected | Tell the patient |

Allowed changes:

- `pending` to `sent` or `email_failed`
- `email_failed` to `sent`, by sending again or by the portal
- `sent` to `email_failed`, when the email comes back later
- `sent` to `approved`, `partly_approved` or `rejected`
- between the three decided statuses, only when staff correct a decision (GP-45)

"Review due" and "Too early" are flags on a Pending request, not statuses.

## Grouping by end date

1. Take the medicine that ends first.
2. Add every medicine that ends on that day or in the next 6 days. They go in one request.
3. The request can be sent without a warning from the day the first medicine's reorder window opens. Before that, "Too early" shows.
4. Repeat from step 1 with the medicines that are left.

The window opens on the patient's first reminder date, typically 7 to 10 days before the end (SRS 04, section 3).

| Medicine | Ends | Request | Send from, "10 days before" |
| --- | --- | --- | --- |
| A | 15 Jan 2027 | 1 | 6 Jan 2027 |
| B | 21 Jan 2027 | 1 | 6 Jan 2027 |
| C | 22 Jan 2027 | 2 | 13 Jan 2027 |
| D and E | 4 Feb 2027 | 3 | 26 Jan 2027 |

**The count includes the end date.** "10 days before" 15 January is 6 January, which is end date minus 9. Every example in the SRS and the wireframes follows this: `send_from = due_date - (days_before - 1)`. Subtracting 10 is wrong by one day.

A medicine with no earlier supply in Medspoint has no end date. It goes in the first request, without a "Too early" warning (N).

## Request fields

Lengths and exact checks are proposed.

| Field | Required | Rule | Error message |
| --- | --- | --- | --- |
| Patient, NHS number | yes | filled from the patient record, not typed here | |
| Order from | yes | Website, BeWell app, Pharmacy staff, or Reminder reply (N) | Choose where the order came from. |
| Medicine and strength | at least one | chosen from the medicines list. The same medicine and strength cannot be added twice | Omeprazole 20 mg is added twice. Remove one row. |
| Quantity | yes | whole number, 1 or more | Enter a quantity for each medicine. |
| Send to GP by | yes | NHSmail or GP online portal | Choose how to send the request. |
| GP surgery | yes | filled from the patient record. Staff can choose another active surgery | Select the GP surgery. |
| GP name | no | a GP of that surgery | |
| GP email (NHSmail) | only for NHSmail | filled from the surgery. Must be an nhs.net address (N) | Enter a valid email address. |
| Message to GP | no | up to 500 characters | |

## Request lists

| ID | Requirement | Basis |
| --- | --- | --- |
| GP-01 | Tabs show All, Pending, Sent, Email failed, Approved, Partly approved and Rejected, each with its count | A |
| GP-02 | Columns: request ID, patient, order from, medicines, GP, requested on, status, next action | A |
| GP-03 | Search by patient, request ID or medicine | A |
| GP-04 | Filters: GP, order from, date. The date filter starts on the last 30 days | A |
| GP-05 | The Sent tab shows how it was sent, sent on and days waiting, longest wait first | A |
| GP-06 | The Pending tab reminds staff to send the oldest requests first. It also shows requests older than 30 days | N, the reminder text is on screen 37 |
| GP-07 | A "Review due" or "Too early" flag replaces the Pending label when it applies | A |
| GP-08 | Nothing found: say so and offer Clear filters | A |

## Create a request

| ID | Requirement | Basis |
| --- | --- | --- |
| GP-09 | Start from the GP requests page, the patient list, the patient record or a confirmed reminder | A |
| GP-10 | Staff search for the patient, and can add a new patient from the same page | A |
| GP-11 | An eRD patient cannot be chosen. A message explains that no GP request is needed | A |
| GP-12 | An inactive patient cannot be chosen, as in PAT-39 | N |
| GP-13 | Website and BeWell orders show as Pending | A, how they arrive is open (C1) |
| GP-14 | On the first save, the system creates the request ID, such as GPR-0312 | A |
| GP-15 | A request started from a reminder is filled with the reminder's medicines and linked to it | N |
| GP-16 | If the same patient and medicine already has a Pending, Sent or Email failed request, warn with a link to it. Staff can still continue | N |
| GP-47 | Medicines are requested separately, based on the reorder window of each one | A30 |
| GP-48 | Medicines due within the same 7 days go in one request | A30, how the 7 days are counted is N |
| GP-49 | If an order covers more than one group, staff see the groups by end date. Saving creates one Pending request for each group, each with its own request ID | N |
| GP-50 | If the patient already has a Pending request for the same 7 days, staff can add the medicine to it | N |

## Check and send

| ID | Requirement | Basis |
| --- | --- | --- |
| GP-17 | Staff can add, change and remove medicines before sending | A |
| GP-18 | Save as Pending keeps the request without sending it. Send to GP checks every field first | A |
| GP-19 | Review due: if the patient's "Next GP review" date has passed, show the date and advice that the GP may reject the request | A |
| GP-20 | Too early: if today is before the first reminder date of the medicine that ends first, show when that medicine ends and when the request is due | A |
| GP-21 | Both warnings only inform. Staff can still send. Without a review date or a saved supply, there is no warning | A |
| GP-22 | NHSmail: Medspoint sends the email from the pharmacy's nhs.net account, and the status becomes Sent | A |
| GP-23 | GP online portal: staff send it on the GP website, then enter the date sent, an optional portal reference and a note, and choose Mark as sent | A |
| GP-24 | The date sent cannot be in the future or before the date of the request | N |
| GP-25 | Try a failed email 3 times in 15 minutes. If it still fails, or comes back later, the status becomes Email failed | A/N, the retries are proposed |
| GP-26 | From a failed request, staff can correct the GP email and send again, or use the portal | A |
| GP-27 | Correcting the email changes this request only. Show a note to ask an Administrator to correct the surgery | N |
| GP-28 | Save every send with date, time, method, address, result and staff member | P |
| GP-29 | Pressing Send twice sends one email | N |
| GP-30 | After sending, the medicines cannot be changed | N |

## Request details

| ID | Requirement | Basis |
| --- | --- | --- |
| GP-31 | One page shows the patient, GP, medicines with decisions, and progress from order received to order entered | A |
| GP-32 | View email shows the exact text that was sent | A |
| GP-33 | **Removed.** There is no follow-up with the GP. A request stays Sent until staff record an answer | A30, replaces client answer 14 |
| GP-34 | The GP requests tab of the patient record shows the same requests and actions | A |

## Synchronisation

The GP gives a one-off short supply, so that all the patient's medicines later end on the same date.

| ID | Requirement | Basis |
| --- | --- | --- |
| GP-51 | The pharmacy team sees a flag when a patient's medicines keep ending on different dates | A30 |
| GP-52 | The flag appears when the patient's Repeat medicines ended more than 7 days apart in each of the last 2 supplies. Only one open flag per patient | N, open (C4) |
| GP-53 | From the flag, staff add a request for a one-off short supply to the message to the GP, or dismiss the flag. The system works out the days for each medicine, up to the latest end date. Save the name and time | A, dismissing is N |
| GP-54 | The GP decides on the short supply. Medspoint changes no dates until staff enter the new order | N |

Short supply days are a plain difference, latest end date minus this medicine's end date: 30 December to 20 January is 21 days, 2 January to 20 January is 18. The medicine that ends last needs none.

## Record the GP decision

| ID | Requirement | Basis |
| --- | --- | --- |
| GP-35 | Staff choose Approved or Rejected for each medicine. A rejected medicine needs a reason | A |
| GP-36 | Staff enter the date of the GP reply and how it was received. A note is optional | A |
| GP-37 | "Received by" offers NHSmail, GP online portal, RXWeb and Phone | N, the screen shows only NHSmail |
| GP-38 | The reply date cannot be before the date sent or in the future | N |
| GP-39 | The system sets the status: all approved, all rejected, or partly approved | A |
| GP-40 | Approved medicines go ahead without waiting for the rejected ones | A |
| GP-41 | After approval, staff check RXWeb and choose Enter order when the prescription arrives. Nothing is ordered automatically | A |
| GP-42 | The order form opens with only the approved medicines and is linked to the request | N |
| GP-43 | After a rejection, staff tell the patient to contact the GP and choose Mark patient told. Save the name and time | A |
| GP-44 | Create new request copies the rejected medicines into a new Pending request, linked to the old one | A/N, the copy is proposed |
| GP-45 | Staff can correct a wrong decision until an order is entered. The history keeps the old decision | N |
| GP-46 | If two people work on the same request, the second to save sees a message to reload first | N |

## Messages

Use these exact words. The first five follow the wireframes, the rest are proposed. "/" separates the bold first line from the second. Field errors are in "Request fields".

| When | Message |
| --- | --- |
| Sent by NHSmail | GP request GPR-0312 sent to Dr. Sarah Ahmed by NHSmail / Next: record the decision when the GP replies. |
| Review date has passed | GP review was due on 15/12/2026 / The GP may reject this request. Ask the patient to book a review with the GP surgery. |
| Request is early | Too early: this medicine lasts until 17/01/2027 / The next request is due from 08/01/2027. Save it as Pending, or send it now if the patient needs it early. |
| Email failed | The email did not reach the GP / Check the GP email address and send again, or use the GP online portal. |
| Decision saved | Decision saved for GPR-0312: partly approved / Next: enter the order when the prescription arrives in RXWeb. |
| Same medicine already requested | GPR-0309 already asks for this medicine. Open it, or continue. |
| Address is not nhs.net | Enter an nhs.net address. Patient details can only be sent there. |
| A medicine has no decision | Choose Approved or Rejected for each medicine. |
| Rejected without a reason | Enter the reason. |
| Someone else saved first | This request was changed by someone else. Reload the page to see the latest details. |

An inactive patient uses the message in the `patients-module` skill: "This patient is inactive. Make the patient active first."

## Email to the GP

The wording is proposed. The subject has no patient details.

```text
Subject: Repeat prescription request GPR-0312

Dear Dr. Sarah Ahmed,

Please review this repeat prescription request.

Patient: Amina Rahman
NHS number: [full number]
Medicines: Omeprazole 20 mg, 28 capsules. Folic acid 5 mg, 28 tablets
Message: [staff message, if any]

If you approve, please send the prescription to Medspoint Pharmacy through EPS. If you reject a medicine, please reply with the reason.

[Pharmacy name, phone and nhs.net address]
```

Added when staff ask for synchronisation (N):

```text
Please give a one-off short supply: Omeprazole 20 mg for 21 days and Folic acid 5 mg for 18 days.
```

## Privacy

- The email goes only from an nhs.net account to an nhs.net address. Blocking other addresses is proposed.
- Patient names, NHS numbers and medicines never appear in email subjects, web addresses or server logs (proposed).
- Riders never see GP requests.
- The quality targets in the `auth-module` skill also apply.

## Acceptance tests

| Test | Expected | Covers |
| --- | --- | --- |
| Open GP requests | Every tab shows its count, and the counts add up to All | 01 |
| Search for an eRD patient in New GP request | "Not needed" shows, the patient cannot be chosen | 11 |
| Send with no source, a repeated medicine and an empty quantity | Three errors, nothing sent | 18, fields |
| Review date 15/12/2026, today 22/12/2026 | The review warning shows, Send still works | 19, 21 |
| Today 22/12/2026, medicine ends 17/01/2027, 10 days before | The warning shows 08/01/2027 as the next due date | 20 |
| Send to an address that is not nhs.net | Refused with a message | Fields |
| Press Send twice quickly | One email sent | 29 |
| The mail server refuses the address | After the retries, status is Email failed | 25 |
| Correct the address and send again | Status is Sent. The surgery's saved address has not changed | 26, 27 |
| Mark a portal request as sent with tomorrow's date | Refused | 24 |
| Approve one medicine and reject one | Partly approved. Enter order opens with one medicine | 39, 40, 42 |
| Reject a medicine without a reason | Refused | 35 |
| Reply date before the date sent | Refused | 38 |
| Save a decision with one medicine undecided | 422, nothing saved | 35 |
| An order has medicines that end on 15, 21 and 22 January 2027 | Two Pending requests. The first covers 15 and 21 January, from 6 January. The second is from 13 January | 47 to 49 |
| Mark patient told | The name and time show in the progress list | 43 |
| Request a medicine that is already waiting for the GP | A warning links to the open request | 16 |
| Two people record a decision for one request | The second save is refused with the reload message | 46 |
| Rider app calls a GP request endpoint | 403 | Permissions |
| Two Repeat medicines end 12 days apart in each of the last 2 supplies | One flag | 51, 52 |
| The same, but only in the last supply | No flag | 52 |
| Add the short supply request. Medicines end on 30 December, 2 January and 20 January | The message asks for 21 days of the first and 18 of the second. The flag is closed as requested | 53 |
| Dismiss the flag | It disappears. The name and time are saved | 53 |
| A request stays Sent for a long time | Nothing marks it as late, no follow-up is created | 33 |

Not in the SRS, but add them:

| Test | Expected |
| --- | --- |
| A dispatcher opens a request and its sends | Only the last 4 digits of the NHS number, also inside the email text |
| Create or copy a request for an eRD or inactive patient by calling the API | Refused |
| Send to `gp@fakenhs.net` | Refused |
