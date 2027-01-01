---
name: reminders-module
description: Requirements and build guide for the MedsPoint reminders module (SRS 04 and the V2 wireframes, screens 45 to 59). Use whenever work touches medicine reminders, reminder settings, days before and send times, medicine end dates or send dates, the short supply rule, reminder emails and their scheduled send job, failed or unanswered reminders, the Today, Upcoming, No reply and Confirmed tabs, recording a patient's reply, or patients who want no reminders, in backend/ or frontend/, and when another module (patients, orders, GP requests, deliveries) plans, shows, stops or points to a reminder, or needs the "next reminder" date.
---

# Reminders module

A patient with a Repeat prescription gets an email before the medicine runs out, so that the GP has time to approve and the pharmacy to deliver. Staff record the reply. If the patient needs the medicine, the next step is a GP request.

One **reminder** covers the medicines of a supply that end within the same 7 days. It has one or more **messages**, for example 10 and 5 days before the end. Keep the two apart in code and in texts: the SRS and the wireframes use "reminder" for both.

**In scope:** end dates and send dates, general settings, adding and changing a reminder, sending by email, lists, details, replies, stopping messages.

**Out of scope:** SMS, push notifications, a patient login and one-click reorder. eRD and One-off prescriptions get no reminder. Delivery messages belong to Deliveries, the request after a reply to GP requests, and days of supply to Orders.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): REM-01 to REM-50, permissions, statuses, date rules, settings, form fields, messages, email text, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, database rules, endpoints, which statuses each action accepts, existing code to reuse
- [references/screens.md](references/screens.md): wireframe screens F2 and 45 to 59, and screens with no design
- [references/open-points.md](references/open-points.md): gaps and contradictions in the sources, questions for the client

## Workflow

1. **Find the REM IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Reminders/` and `frontend/src/modules/reminders/`, then at "What can be built now". If something the task needs is missing, tell the user before writing migrations.
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. Ask only about points that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add the domain to `DomainServiceProvider`.
5. **Test** each REM ID in `backend/tests/Feature/Reminders/`, using the acceptance tests in requirements.md. Freeze the time, and use `Mail::fake()`. Run the full suite.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" still need client approval. Build them as written, but keep their numbers in `config/reminders.php`: 3 tries in 15 minutes, 08:00 to 20:00, the 5 minute job. Days before, send times and staff call days are settings in the database, never in code or config.

## Rules that are easy to break

**Dates**
- The start date is day 1, and the end date counts too: `end = start + days - 1`, `send = end - days_before + 1`. 30 days from 01/01/2027 end on 30/01, and "10 days before" is 21/01, not 20/01.
- `days_before` must be smaller than the days of supply. Messages from the settings that do not fit are left out. If none is left, plan one at half the supply, rounded down. A 1-day supply gets no reminder.
- A group is the first end date plus the next 6 days. A medicine that ends 7 days later gets its own reminder. Reuse `EndDateGroups::split()`, so that one reminder leads to one GP request.
- The server works out every date, in one function used by preview, create, change and the order form. Never accept an end or send date from the client.
- Send times are UK time. Store `send_date` and `send_time` as staff see them and compare them with the time in Europe/London. Converting to UTC when saving is an hour wrong after the clocks change.

**Sending**
- Each planned message goes once, even if the job runs twice or on two servers. Claim the `reminder_times` row under a lock, create its `reminder_messages` row (unique `reminder_time_id`), then queue the email after the commit.
- The queued job carries only the message ID. Addresses and text would stay readable in `jobs` and `failed_jobs`.
- Just before sending, check again: the reminder is still open, the patient is active, allows reminders and has an email, and the medicines are not already ordered (REM-18).
- "Newer order" never means the order that created the reminder. An "open GP request" never means the one that led to that order. Getting this wrong stops every reminder without an error.
- If several messages are overdue, send one, not all of them. Never write that a medicine "is due to run out" on a date that has passed.
- The later text says "We wrote to you on ...". Use it only if an earlier message was really sent. Otherwise use the first text.
- Refuse the `log` mailer outside tests, as `GpMailer` does: it writes the address and the text to the log. It is the default mailer in this project.
- Save the exact text that was sent. View message reads it from the table and never builds it again.

**Statuses**
- The server sets the status. No endpoint accepts one from the client.
- When a reminder is confirmed or closed, its planned rows become `stopped` in the same transaction. Lock the reminder first, both here and in the send job, so that no message goes out after a reply.
- A failed message does not stop the later ones. They are still tried on their dates.
- "No email" is not a status. It is `failed` without an address, and it shows in the No reply tab.
- Check `version` in the update itself. No rows updated means 409 `VERSION_CONFLICT`.

**Settings**
- Copy the settings into each new reminder. A later change never alters an existing one.
- Time and staff call days start empty. The 09:00, second reminder and 2 days on the wireframes are examples: do not seed them. Until they are filled in, no reminder is created.
- Completing the settings plans reminders for the current supplies. Without a limit this can email many patients on the same day (open point B10).

**Privacy and history**
- The email never holds a medicine name, a condition or the NHS number, and no advertising. This includes the subject.
- Keep names, addresses, medicines and message text out of logs and URLs. Mail server errors can repeat the address, so save a short reason, not the raw error.
- Without `patients.view_nhs_number`, show only the last 4 digits and do not search by NHS number, as in the `patients-module` skill.
- Riders get 403 on every endpoint here.
- Never delete reminders, messages or events. "Remove" closes a reminder. Do not expose `BaseRepository::delete()`.

## What can be built now

**State:** built on 1 January 2027, backend and frontend, except REM-05 and the delivery reports of REM-19 and 22. Real sending has not been tried. Decisions are in open-points.md.

Checked on 1 January 2027. Check again before relying on it. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Permissions, Patients, Medicines, Orders, GP requests | built | everything | |
| Deliveries | delivery requests are built, but nothing sets an order to Delivered until the rider modules exist | REM-05, "Next delivery" in the progress | Ask before offering "Delivery date". Reminders that count from delivery would wait for ever |
| Scheduler | built: `medspoint:send-reminders` every 5 minutes | REM-17, 44 | A server needs the cron entry from "Going live" in `docs/architecture.md` |
| Email supplier and sender address | not chosen | real sending, "Delivered", late bounces: REM-19, 22 | Build and test with `Mail::fake()`. Show "Email sent", never "Delivered". Never say that sending works until it has been tried |

List what is left out in the summary, with its REM IDs.

## Changes in other modules

Done on 1 January 2027, except Deliveries.

- **Orders:** saving an order plans its reminders in the same transaction (REM-01), and editing it updates them (REM-07). Show the first reminder date on the order form, and the next reminder and View reminder on the order (OR-22 to 25, 46, 48). Settles orders B5 and B8.
- **GP requests:** add `gp_requests.reminder_id`, start a request from a confirmed reminder (GP-09, 15), and replace `gp_requests.grouping.reminder_days_before` with the real first reminder date (GP-20).
- **Patients:** the Next reminder column and the Reminders tab, including linked records (PAT-09, 27). Marking a patient inactive closes the open reminders in the same transaction (REM-25, PAT-37). Making the patient active again does not restart them.
- **Deliveries**, later: call this module's service with the delivery date, which sets the dates of a waiting reminder.

Avoid a circle between modules. As in `docs/architecture.md`, give the others one small class each, such as `ReminderPlanner` for Orders and `ReminderLookup` for dates, that does not depend on them.
