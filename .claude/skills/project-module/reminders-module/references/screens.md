# Screens

From "Reminders wireframes v2", F2 and screens 45 to 59. Use the layout and the colours of the finished modules. The blue box under each drawing is a note for the team, not part of the page.

## Contents

- Flow
- Lists: 45, 46, 47, 50, 54, 59
- Details: 48, 51, 52
- Dialogs: 49, 53
- Settings: 55, 56
- Add reminder: 57, 58
- Where the drawings differ from the SRS
- Screens with no design

## Flow (F2)

Set the reminders (55, 56) → dates planned (46, 57, 59) → email is sent (45, 53) → patient replies (48) → record the reply (49) → confirmed (50, 52) → GP request (28, in the `gp-requests-module` skill).

Sidebar: Reminders, with a bell, under Pharmacy between Patients & customers and GP requests.

## Lists

Title "Reminders", text "Sent by email on the days set in Reminder settings." Buttons "Reminder settings" (outline) and "+ Add reminder" (black).

Tabs with counts: Today, Upcoming, No reply, Confirmed. Search "Search by patient, NHS number or medicine". Filter "GP: All". Below: "Showing 1–6 of 18", Previous and Next.

The patient name is a link to the reminder. Medicines show as "Amlodipine 5 mg, +1 more".

| Screen | Columns | Rows |
| --- | --- | --- |
| 45 Today | Patient, Medicines, Medicine start, Medicine ends, Reminder date, Status, Action | Email sent: Record reply (black). Email failed: View. Confirmed: View |
| 46 Upcoming | the same | Scheduled: View. Earliest reminder date first |
| 47 No reply | Patient, Contact number, Medicines, Medicine ends, Last reminder, Days left, Status, Action | No reply, or No email with "Not sent" as the last reminder. Both: Record reply. Text: "Fewest days left first. Call the patient, then record the reply." |
| 50 Confirmed | Patient, Medicines, Medicine ends, Confirmed on, Reply by, Next step | "Create GP request" (black), or the text "GP request created". Newest first |

Status labels: Email sent and Scheduled grey, Email failed, No reply and No email red outline with a warning sign, Confirmed black with a tick.

Today also shows reminders that were confirmed today, so one reminder can be in two tabs. The tab counts do not add up to a total, and there is no All tab.

**54 None due today:** "No reminders due today", "The next reminder is on 28/12/2026.", button "View upcoming".

**59 After adding:** the Upcoming tab with the blue message. **50 after a reply:** the Confirmed tab with the blue message.

## Details

Link "← Reminders". Patient name with the status label. Line: "PT-1031 · Repeat · Dr. Sarah Ahmed · 07700 900131" and "View patient".

| Part | Content |
| --- | --- |
| Four cards | Medicine start, Medicine for (30 days), Medicine ends, Reminder date |
| Medicines | Medicine, Quantity (30 tablets), Lasts (30 days), Ends on |
| Messages | Sent on, Channel, Sent to, Status (Delivered, or Email failed) |
| Progress | Medicine started; Reminder sent; Patient reply; GP request; Next delivery |

| Screen | Buttons | Progress |
| --- | --- | --- |
| 48 Email sent | View message, Record reply | "Reminder sent", "22/12/2026 09:00 · Email". "Patient reply", "Second reminder on 27/12/2026" |
| 51 Email failed | Edit contact details, Send again | "Email failed" in red, with date and time. "Patient reply", "Not started" |
| 52 Confirmed | View message, Create GP request | "Patient confirmed", "21/12/2026 · Phone · Ella Brooks". "GP request", "Staff create it from this reminder" |

Open steps: "GP request", "Created after the patient confirms"; "Next delivery", "A new reminder is set".

51 also has the red box with the Email failed message. It has no Record reply button, but REM-23 lets staff call and record the reply: add it.

If the medicines differ, the cards show the one that ends first.

## Dialogs

**49 Record reply:** "Record reply for Laura Bennett", "Amlodipine 5 mg, Folic acid 5 mg · ends on 31/12/2026".

- "What did the patient say? *": "Needs the medicine again" ("Next step: create a GP request"), "Does not need it now" ("No request is created"), "Medicine has changed" ("Ask the patient to contact the GP")
- "Reply received by *": Phone, Email, In person
- "Note", "Optional"
- Cancel, Save reply

**53 Reminder message:** "To: Laura Bennett · laura@example.com", tab "Email", the text, "Medicine names are left out to protect patient privacy." Buttons Close and Send again.

## Settings (55, 56)

"Reminder settings", "Used for every new reminder. Staff can change them for one patient."

- "Count the medicine days from *": "Medicine start date" ("The date on the prescription"), "Delivery date" ("The day the patient got the medicine")
- "Reminders for each supply *": rows "First reminder [10] days before, at [09:00] Remove", then "+ Add another reminder". Text: "Later reminders stop when the patient orders or replies. Two reminders cannot have the same days before."
- "Send by": "Email", as text
- "If there is no reply to the last reminder *": "Staff call after [2] days"
- "Order options shown in the message": Website, BeWell app, GP surgery or clinic, Pharmacy staff
- Preview message, Save settings

On the right, both follow what is typed:

- "Example: 30 days of medicine": 01/01/2027 Medicine starts, 21/01/2027 First reminder, 10 days left, 26/01/2027 Second reminder, 5 days left, 30/01/2027 Medicine ends
- "First reminder for each supply": 10 days "Day 6 (5 days before)", 20 days "Day 11", 30 days "Day 21", 60 days "Day 51"

56 is the same page with the blue message at the top.

## Add reminder (57, 58)

"Add reminder", "Choose the patient and medicines. The dates are worked out for you."

- "Patient *": "Amina Rahman · PT-1001 · Repeat"
- "Medicines *": checkbox, Medicine, Start date, Days of supply, Ends on. Text: "Start date and days come from the prescription. Staff can correct them. Medicines that end within the same 7 days go in one reminder. Others get their own."
- "Count the medicine days from *", "Reminders *" as in the settings
- Cancel, Save reminder

On the right: "First reminder will be sent on", the date in large type, "By email at 09:00 to amina@example.com", "Second reminder: 26/01/2027, 5 days left", then "Preview message".

58 with errors: red fields, the message under the medicines table and under the message row, "—" for an end date that cannot be worked out, and on the right "Correct the marked fields to see the date."

## Where the drawings differ from the SRS

| Screen | Difference | Build |
| --- | --- | --- |
| 45 to 47 | A reminder from an earlier day that failed or has no reply is in no tab | Keep it in Today (REM-29) |
| 45 to 54, 59 | A Type column and a "Prescription type" filter, but only Repeat patients get reminders | Leave both out, unless C1 changes |
| 49 | Two of the three replies have no status | Closed |
| 49 | Only Phone is shown | Phone, Email and In person |
| 53 | "Through your GP surgery or clinic", "By calling the pharmacy team" | The SRS text, until C9 |
| 55 | A second reminder, 09:00 and 2 days are filled in | Examples. Staff fill them in |
| 57 | No field for the staff call days, which the SRS requires | Add it, as in the settings (B13) |
| 18, patient record | "Delivered on", but no medicine start date | "Counted from", with the date used |
| 18 to 20, patient record | "Messages: SMS, then email" | Say that this is for delivery messages |

## Screens with no design

Ask for a design, or propose a simple one in the style of the others.

- Change or remove a scheduled reminder
- Preview of a later message
- Settings that are not complete yet
- Closed reminders on the patient record
- Warning that a send date has passed
- A patient who asked for no reminders, and where staff record it
- Added here: details of a Scheduled, Starts after delivery, No reply, No email and Closed reminder
- Added here: Add reminder when the medicines give more than one reminder
- Added here: the message after a reply that closes the reminder, and after Send again
