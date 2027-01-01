# Requirements

From SRS 04, "Reminders", 30 December 2026.

Basis: **A** agreed, answered by the client, or shown in the V2 wireframes. **A30** answered on 30 December 2026. **N** proposed in the SRS and needs approval. **A/N** the feature is agreed but part of it is not. The client has not signed off the wireframes (C10).

## Contents

- Permissions
- Statuses
- Date rules
- General settings
- Add reminder fields
- Create and calculate
- Settings
- Send the message
- Lists and details
- Reply and next step
- Messages on screen
- Email to the patient
- Privacy
- Acceptance tests

## Permissions

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `reminders.view` | View reminders | yes | yes | yes* | never |
| `reminders.edit` | Add, edit, send again and record a reply | yes | yes | yes* | never |
| `reminders.settings` | Change the general settings | yes | yes | no* | never |

\* until the client confirms.

## Statuses

| Code | Label | Meaning | Next action for staff |
| --- | --- | --- | --- |
| `waiting_delivery` | Starts after delivery | Counts from the delivery date, and the order is not delivered yet | None |
| `scheduled` | Scheduled | The dates are set and no message has gone | None |
| `sent` | Email sent | At least one message went, and there is no reply. Later messages can still follow | Record reply |
| `failed` | Email failed, or No email | The latest message did not reach the patient, or there is no email address | Correct the address and send again, or call |
| `no_reply` | No reply | The waiting time after the last message has passed | Call, then record reply |
| `confirmed` | Confirmed | The patient needs the medicine, or has ordered it | Create GP request, if there is none yet |
| `closed` | Closed (N) | Finished without an order, with a reason | None |

The labels follow the wireframes. The SRS table says "Sent" and "Failed".

Allowed changes:

- `waiting_delivery` to `scheduled`, when the order is delivered
- `scheduled` to `sent` or `failed`
- `failed` to `sent`, by sending again or when a later message goes
- `sent` to `failed`, when a later message fails or an email comes back
- `sent` to `no_reply`
- `sent`, `failed` or `no_reply` to `confirmed`
- any status before `confirmed` to `closed`

Close reasons: `not_needed`, `medicine_changed`, `already_ordered`, `patient_inactive`, `removed`.

Each message in the list has its own status: `planned`, `sent`, `failed` or `stopped`.

## Date rules

```text
medicine_end_date = start_date + days_of_supply - 1
send_date         = medicine_end_date - days_before + 1
```

The start date is the medicine start date on the prescription, or the delivery date. Staff choose which, in the settings and for one patient.

| Start | Days | Ends | 10 days before | 5 days before |
| --- | --- | --- | --- | --- |
| 1 Jan 2027 | 10 | 10 Jan 2027 | left out | 6 Jan 2027, day 6 |
| 1 Jan 2027 | 20 | 20 Jan 2027 | 11 Jan 2027, day 11 | 16 Jan 2027, day 16 |
| 1 Jan 2027 | 28 | 28 Jan 2027 | 19 Jan 2027, day 19 | 24 Jan 2027, day 24 |
| 1 Jan 2027 | 30 | 30 Jan 2027 | 21 Jan 2027, day 21 | 26 Jan 2027, day 26 |
| 1 Jan 2027 | 60 | 1 Mar 2027 | 20 Feb 2027, day 51 | 25 Feb 2027, day 56 |

**Short supply (N)**

- A message that does not fit, because `days_before` is not smaller than the days of supply, is left out.
- If none is left, plan one at half of the days of supply, rounded down, at the time of the first message in the list. A 10-day supply with only a 10-day message gets 5 days before, on day 6.
- Staff can change the result on Add reminder.
- A 1-day supply gets no reminder.

**Medicines that end on different dates (N for reminders)**

1. Take the medicine that ends first.
2. Add every medicine that ends on that day or in the next 6 days. They share one reminder, with one list of messages.
3. The send dates and the message use the earliest end date. The short supply rule uses the supply of the medicine that ends first.
4. Repeat from step 1 with the medicines that are left.

| Medicine | Ends | Reminder | First message, 10 days before |
| --- | --- | --- | --- |
| A | 15 Jan 2027 | 1 | 6 Jan 2027 |
| B | 21 Jan 2027 | 1 | 6 Jan 2027 |
| C | 22 Jan 2027 | 2 | 13 Jan 2027 |
| D and E | 4 Feb 2027 | 3 | 26 Jan 2027 |

## General settings

| Setting | Choices | Starting value |
| --- | --- | --- |
| Count the medicine days from | Medicine start date, or delivery date | Medicine start date (draft) |
| Reminders for each supply | A list of one or more. Staff add, edit and remove them | One |
| Days before, for each | Whole number, 1 or more. The same number cannot be used twice | 10 (draft) |
| Time, for each | Time of day, UK time | Empty. Staff set it |
| Send by | Email only | Email |
| Staff call after the last message | Whole number of days, 1 or more | Empty. Staff set it |
| Ways to order in the message | Website, BeWell app, GP surgery or clinic, pharmacy staff. At least one | All four |

Staff can change each of these for one patient on Add reminder, except the ways to order.

## Add reminder fields

| Field | Required | Rule | Error message |
| --- | --- | --- | --- |
| Patient | yes | active, with prescription type Repeat | Select the patient. |
| Medicines | at least one | filled from the patient's latest order. Staff tick the ones to include | Select at least one medicine. |
| Start date | for each medicine | filled from the order. Staff can correct it | Enter the start date. |
| Days of supply | for each medicine | whole number, 1 or more | Omeprazole 20 mg: enter the days of supply, 1 or more |
| Count from | yes | medicine start date or delivery date | |
| Reminders | at least one | filled from the settings with the short supply rule | Add at least one reminder. |
| Days before | for each message | 1 or more, and smaller than the days of supply | Enter a number smaller than the days of supply |
| Days before, used twice | | each message needs a different number | This reminder is already in the list. |
| Time | for each message | time of day, UK time | Enter the time to send the reminder. |
| Staff call after the last message | yes | whole number, 1 or more, filled from the settings | Enter the number of days, 1 or more. |

Show all field errors at once: screen 58 has two.

## Create and calculate

| ID | Requirement | Basis |
| --- | --- | --- |
| REM-01 | Each new supply for a Repeat patient gets a new reminder, with every message in the list, when staff save the order | A |
| REM-02 | One-off and eRD prescriptions get no reminder | A for One-off, N for eRD (C1) |
| REM-03 | The system works out the end date and each send date | A |
| REM-04 | Staff choose medicine start date or delivery date, in the settings and for one patient | A |
| REM-05 | When counting from delivery, show "Starts after delivery" until the order is delivered. Then the dates are set | A |
| REM-06 | Staff can add a reminder by hand. The send dates and a preview show before saving | A |
| REM-07 | If staff change the start date, days of supply or days before, the send dates change at once | A |
| REM-08 | Medicines that end within the same 7 days share one reminder. Others get their own | A30 for GP requests, N for reminders (C2) |
| REM-09 | If a send date has already passed, staff see a warning. After saving, one message goes at the next send time, and later messages keep their dates | N (C3) |
| REM-10 | A second reminder for the same patient, medicine and end date is refused | N |
| REM-11 | Staff can change or remove a message until it is sent, and close the whole reminder. Nothing is deleted | N |
| REM-47 | The short supply rule leaves out messages that do not fit | N |

## Settings

| ID | Requirement | Basis |
| --- | --- | --- |
| REM-12 | The settings open from a button on the Reminders page | A |
| REM-13 | New settings apply to new reminders only | A |
| REM-14 | The page shows a worked example and the reminder day for several lengths of supply | A |
| REM-15 | Staff can preview the message | A |
| REM-16 | Every change is saved with old value, new value, who and when | N |
| REM-48 | Several reminders for each supply, each with its own days before and time. At least one must stay | A30 |
| REM-49 | Until each time and the staff call days are filled in, no reminder is created, and the Reminders page asks staff to complete the settings. After saving, reminders are created for the current supplies | N |

## Send the message

| ID | Requirement | Basis |
| --- | --- | --- |
| REM-17 | Send each message in the list once, on its send date, at its own time | A |
| REM-18 | Just before sending, check for an open GP request or a newer order for the same medicines. Leave out medicines that are already ordered. If none are left, no message goes. The reminder becomes Confirmed if a message went before, or closed as `already_ordered` if not | N |
| REM-19 | Save every message with date, time, address and result: sent, delivered or failed | A |
| REM-20 | No email address: nothing is sent, the status is Failed, and the No reply tab shows "No email" so that staff call | N |
| REM-21 | **Removed.** It covered email and SMS together | A30 |
| REM-22 | Try a failed message 3 times in 15 minutes. Then the status is Failed. Later messages are still tried on their dates | A/N, the retries are proposed |
| REM-23 | From a failed reminder, staff can edit the contact details, send again, or call and record the reply | A |
| REM-24 | If the system was down at the send time, the message goes when it is back, but only between 08:00 and 20:00 UK time | N |
| REM-25 | An inactive patient gets no reminders. Open ones are closed, as in PAT-37 | A |
| REM-26 | A patient who asks for no reminders gets none. Staff see this on the reminder and call instead | N (C5) |
| REM-50 | Later messages stop as soon as the patient replies or orders, or the reminder is closed | N (C7) |

## Lists and details

| ID | Requirement | Basis |
| --- | --- | --- |
| REM-27 | Tabs: Today, Upcoming, No reply and Confirmed, each with its count | A |
| REM-28 | Today and Upcoming show patient, medicines, medicine start, medicine ends, next reminder date, status and action | A |
| REM-29 | Today also keeps earlier reminders that failed or still wait for a reply, until staff act or they become No reply | N |
| REM-30 | No reply shows the contact number, when the reminder was sent and the days left, fewest days first | A |
| REM-31 | Confirmed shows the date, how the patient replied and the next step | A |
| REM-32 | Search by patient, NHS number or medicine. The filter is GP | A |
| REM-33 | If nothing is due today, show the date of the next reminder | A |
| REM-34 | The details page shows dates, medicines, messages and progress, from medicine started to the next delivery | A |
| REM-35 | The Reminders tab of the patient record lists the same reminders, including closed ones | A/N, closed ones are proposed |

## Reply and next step

| ID | Requirement | Basis |
| --- | --- | --- |
| REM-36 | Staff record what the patient said, how the reply came, and an optional note | A |
| REM-37 | "Reply received by" offers Phone, Email and In person | N |
| REM-38 | Needs the medicine again: the status becomes Confirmed | A |
| REM-39 | The next step is Create GP request. The reminder shows "GP request created" when it is done | A |
| REM-40, 41 | **Removed.** They covered eRD patients, who get no reminder now | A30, our reading |
| REM-42 | Does not need it now: no request is created, and the reminder is closed. The next order starts a new one | A30 |
| REM-43 | Medicine has changed: staff ask the patient to contact the GP, and the reminder is closed | A/N, closing is proposed |
| REM-44 | No reply or order: the next message goes on its date. After the last message and the set number of days, the status becomes No reply and staff call | A30 for the list, N for the staff call |
| REM-45 | If the patient orders by any way after a message, the GP request or the new order confirms the reminder | N |
| REM-46 | If two people work on the same reminder, the second to save sees a message to reload first | N |

## Messages on screen

Use these exact words. The first four follow the wireframes, the rest are proposed. "/" separates the bold first line from the second.

| When | Message |
| --- | --- |
| Reminder added | Reminder added for Amina Rahman / The first email will be sent on 21/01/2027 at 09:00. |
| Settings saved | Reminder settings saved / New reminders will use these settings. |
| Reply saved | Reply saved for Laura Bennett / Next step: create the GP request. |
| Email failed | The email did not reach the patient / Check the email address and send again, or call the patient. |
| Send date has passed | This send date has already passed. The message will go at the next send time. |
| Same reminder exists | This patient already has a reminder for this medicine and end date. |
| No email address | This patient has no email address. Add one, or call the patient. |
| Someone else saved first | This reminder was changed by someone else. Reload the page to see the latest details. |

"Next step: create the GP request." is only for "Needs the medicine again". An inactive patient uses the message in the `patients-module` skill.

## Email to the patient

The wording is a draft (C9). The SRS gives no subject. Number only the ways to order that are switched on, from 1.

First message:

```text
Hello [first name],

Your medicine from Medspoint Pharmacy is due to run out on [medicine end date]. You can order your next prescription now:

1. On our website, medspoint.co.uk
2. In the BeWell app
3. At your GP surgery or clinic
4. By calling or visiting the pharmacy team

Medspoint Pharmacy
```

Every later message (N):

```text
Hello [first name],

We wrote to you on [date of the message before]. Your medicine from Medspoint Pharmacy is due to run out on [medicine end date]. If you still need it, please order now. If you have already ordered, you do not need to do anything.

[The same ways to order]

Medspoint Pharmacy
```

## Privacy

- The message never names a medicine, a condition or the NHS number, and has no advertising.
- Message text and addresses never appear in server logs (N).
- Riders never see reminders.
- The quality targets in the `auth-module` skill also apply.

## Acceptance tests

| Test | Expected | Covers |
| --- | --- | --- |
| 30 days from 1 January 2027, messages 10 and 5 days before | Ends 30 January. Messages on 21 and 26 January | 03, 48 |
| The same with 20, 28 and 60 days | First messages on 11 January, 19 January and 20 February | 03 |
| 10 days of supply, messages 10 and 5 days before | One message, on 6 January | 47 |
| 10 days of supply, only a 10-day message | One message 5 days before, on 6 January | 47 |
| 1 day of supply | No reminder | 47 |
| Add a third reminder in the settings, 2 days before at 14:00 | New reminders have three messages. Scheduled ones keep their list | 13, 48 |
| Use 5 days before twice, or remove the only reminder | An error shows, nothing is saved | General settings |
| Leave a time empty | No reminders are created, and the page asks staff to complete the settings | 49 |
| Count from delivery, order not delivered | "Starts after delivery", with no dates | 05 |
| The order is delivered on 5 January, 30 days | Ends 3 February, first message on 25 January | 05 |
| 0 days of supply, or 35 days before for a 30-day supply | An error under the field, nothing is saved | Fields |
| The send job runs twice at the same moment | One message | 17 |
| An open GP request for the medicine before the first message | No message. Closed as already ordered | 18 |
| The patient orders after the first message | Confirmed, and the second message is stopped | 45, 50 |
| Medicines end on 15, 21 and 22 January | Two reminders. The first covers 15 and 21, with its first message on 6 January | 08 |
| No email address | Nothing is sent. The No reply tab shows "No email" | 20 |
| The email address does not exist | Failed. After staff correct it and send again, Sent | 22, 23 |
| Record "Needs the medicine again" | Confirmed. Create GP request opens with the same medicines | 38, 39 |
| Record "Does not need it now" | Closed, with the reason. No GP request, and later messages stop | 42, 50 |
| No reply after the first of two messages | The second goes on its date | 44 |
| No reply after the last message and the set number of days | No reply, and the patient is in that tab | 44 |
| Mark a patient inactive | Scheduled reminders are closed | 25 |
| Save a One-off or eRD order | No reminder | 02 |
| A message set for 09:00 on 29 March 2027, after the clocks change | Goes at 09:00 UK time, which is 08:00 UTC | 17 |
| Rider app calls a reminder endpoint | 403 | Permissions |

Not in the SRS, but add them:

| Test | Expected |
| --- | --- |
| An order entered from a GP request, with no newer order | Its reminder is sent. Its own order and GP request do not stop it |
| A reply is saved while the send job holds the same reminder | Either the message went first, or it never goes |
| The first message failed, then the second goes | The second uses the first text, without "We wrote to you on" |
| Two messages are overdue after the system was down | One message |
| The system comes back at 23:00 | Nothing goes before 08:00 |
| The `jobs` and `failed_jobs` tables and the log after a send and a failure | No name, address or message text |
| The settings change after a reminder is scheduled | The reminder keeps its dates, staff call days and list |
| A dispatcher searches by NHS number | No match by number, and only the last 4 digits show |
| The order is edited before its first message | The dates of the reminder change with it |
| A linked patient | Reminders of both records show, on the main one |
