---
name: settings-module
description: Requirements and build guide for the MedsPoint settings module (Users, roles, settings and activity logs wireframes, F20 and screens 172 to 177). Use whenever work touches the Settings page, GP surgeries and GPs that staff choose, the surgery's email address, the SMS and email tab, which message goes to a patient by SMS or email (Delivery booked, Out for delivery, Delivered, New delivery date, Reminder to order), or an SMS provider, in backend/ or frontend/, and when another module sends a message to a patient or adds a setting.
---

# Settings module

An Administrator keeps the lists and rules that all staff use. Two tabs: the GP surgeries that staff can choose, and how each message goes to patients. Both decide where patient data is sent, so each change needs a check and a record.

**In scope:** the Settings page with its two tabs, add and edit a GP surgery, and the choice of SMS and email for each message.

**Out of scope:** writing and sending the messages (the module that owns the event), the reminder settings (`reminders-module`, screen 55), the forecast settings (`inventory-module`, screen 161), and choosing a surgery for a patient (`patients-module`).

## Sources

1. **"Medspoint - Users, roles, settings and activity logs wireframes.pdf"**, received on 1 January 2027: F20 and screens 172 to 177
2. `patients-module` and `gp-requests-module`: surgeries with several GPs, and nhs.net addresses only. They come from an SRS and win on GP surgeries
3. `reminders-module`: reminders go by email only

There is no SRS for this module. The SET IDs, the table and the endpoints for messages were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): SET-01 to SET-29, permissions, form fields, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, endpoints, each step in order, rules for modules that send messages
- [references/screens.md](references/screens.md): screens F20 and 172 to 177, and cases that are not drawn
- [references/open-points.md](references/open-points.md): contradictions, security findings, questions for the user and client

## Workflow

1. **Find the SET IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** GP surgeries are built in `backend/app/Domains/Patients/` and `frontend/src/modules/patients/`. Then look at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. B1 (nhs.net), B2 (several GPs) and A1 (nothing sends delivery messages) come first. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Surgeries stay in the domain `Patients`. Only the message settings are new: domain `Settings`, added to `DomainServiceProvider`.
5. **Test** each SET ID in `backend/tests/Feature/Settings/`, and keep `tests/Feature/Patients/GpSurgeryTest.php` passing. Run the full suite.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval.

## Rules that are easy to break

**GP surgeries**
- The email address must be on nhs.net. GP requests with an NHS number and medicines go there. The wireframes show `example.com` and no asterisk: that is example data, not permission to drop the check.
- Use `NhsMailAddress::isValid()` or `NhsNetAddress`, which compare the whole domain. `gp@fakenhs.net` is not nhs.net.
- A change of this address sends patient data somewhere else from the next request. `GpSurgeryService` records the old and the new one with the person. Never save a surgery without it.
- A surgery or GP is never deleted. Inactive means that it cannot be chosen any more. Patients who have it keep it.
- A surgery can have several GPs. The form with one GP name must not delete or rename the others.

**Messages to patients**
- The server owns the list of messages and channels. Refuse an unknown one, and refuse SMS for the reminder.
- SMS first. Email goes only when SMS is off, fails, or there is no mobile number: never both for one event.
- Both boxes empty means that the patient hears nothing. Ask before saving that.
- Read the settings when the message is sent, not when it is planned (SET-22).
- `reminders_allowed` of a patient, and every other refusal, still counts. A setting can switch a message off, never force one.
- Do not show a switch that does nothing. See "What can be built now".

**Secrets**
- Passwords and keys of mail and SMS providers stay in `.env`. They are never on this page, in the database, or in an answer.

**Text of an SMS**
- No medicine, NHS number, address or full name. Other people can read a locked phone. Sign-in links do not belong in it either.

**Access**
- `settings.manage` on every endpoint that writes, and on reading the message settings. Staff without it still need `GET /gp-surgeries` for their forms.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| GP surgeries and GPs: tables, endpoints, page, dialog, tests | built, in Patients | SET-01 to 12 | |
| Permission `settings.manage` | built | everything | |
| Reminder emails (`ReminderMailer`) | built | the row "Reminder to order" | |
| Delivery messages: text, job, history | **not built** | the other four rows | The boxes would have no effect. See open point A1 |
| SMS provider | **not built, not chosen** | the whole SMS column | No SMS can go. See open point C1 |
| Out for delivery, Delivered | nothing sets them: no rider app | two of the rows | The event never happens |
| Activity logs (`activity-logs-module`) | built | the history | |

So the tab GP surgeries can be finished now. **The tab SMS and email controls only one message that exists.**

**State:** built on 1 January 2027 in `backend/app/Domains/Settings/` and `frontend/src/modules/settings/`. GP surgeries stay in the domain `Patients`. Endpoints: `docs/modules/Settings.md` and `Patients.md`. Left out: the SMS column and the four delivery messages.

List what is left out in the summary, with its SET IDs.

## Sending a message to a patient from another module

1. Add a case to `PatientMessage` with its text "When it is sent" and the channels it may use.
2. Ask `PatientMessageService::isSentByEmail($message)` in the job, just before sending. With a second channel, change it to give the channels in order, or none.
3. Save each try with its channel and result, as `reminder_messages` does. The provider's answer can hold the number: keep it out of the log.
4. Queue only IDs. `jobs` and `failed_jobs` can be read.
