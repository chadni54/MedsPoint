---
name: gp-requests-module
description: Requirements and build guide for the MedsPoint GP requests module (SRS 03 and the V2 wireframes). Use whenever work touches GP requests or repeat prescription requests, request statuses and tabs, grouping medicines by end date, the reorder window, "Too early" or "Review due" warnings, sending to a GP by NHSmail or the GP online portal, failed GP emails, recording a GP decision, telling a patient about a rejected medicine, or medication synchronisation and short supplies, in backend/ or frontend/, and when another module (patients, reminders, orders) starts, lists or points to a GP request.
---

# GP requests module

A GP request asks a patient's GP to approve a repeat prescription. Staff check it, send it by NHSmail or the GP online portal, and record the GP's answer for each medicine.

An order can come in 3 ways, and only the third needs this module:

1. New prescription: the GP writes it after an appointment.
2. Repeat, asked directly: the patient asks the GP or uses the NHS App. This includes eRD.
3. Repeat through Medspoint: website, BeWell app, pharmacy staff or a reminder reply.

**In scope:** lists, new request, grouping by end date, check and send, warnings, failed emails, GP decision, telling the patient, the synchronisation flag.

**Out of scope:** any connection to NHS Spine, EPS, IM1, RXWeb or the GP's software. Also repeat count, eRD batch number, one-click reorder, and follow-up with the GP. GP surgeries and the review date belong to Patients, reminder dates to Reminders, and entering the order to Orders.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): GP-01 to GP-54, permissions, statuses, grouping, fields, messages, email text, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, database rules, endpoints, which statuses each action accepts
- [references/screens.md](references/screens.md): wireframe screens 28 to 32 and 36 to 44a, and screens with no design
- [references/open-points.md](references/open-points.md): gaps and contradictions in the sources, questions for the client

## Workflow

1. **Find the GP IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/GpRequests/` and `frontend/src/modules/gp-requests/`, then at the modules under "What can be built now". If one that the task needs is missing, tell the user before writing migrations.
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. Ask only about points that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add the domain to `DomainServiceProvider`.
5. **Test** each GP ID in `backend/tests/Feature/GpRequests/`, using the acceptance tests in requirements.md. Run the full suite.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" still need client approval. Build them as written, but keep their numbers in one config file: the 7 day group, 3 tries in 15 minutes, the 30 day filter and the flag rule.

## Rules that are easy to break

**Dates**
- "10 days before" counts the end date: `send_from = due_date - (days_before - 1)`. An end date of 17/01/2027 gives 08/01/2027, not 07/01.
- A group is the first end date plus the next 6 days. A medicine that ends 7 days later starts a new group.
- Group on the server, in one function used by both preview and create.
- "Today" is the date in the UK, not in UTC.
- Too early and Review due never block sending. A review date of today has not passed.

**Sending**
- One press sends one email. Lock the request, create the `queued` row and queue the job after the commit. Disabling the button is not enough.
- The job carries the ID of the send, not the email or patient details, which would stay in the `jobs` and `failed_jobs` tables. It stops if the row is no longer `queued`.
- Check the nhs.net domain on the server again when sending. Compare the part after the last `@`: a check that the text ends in "nhs.net" also accepts `gp@fakenhs.net`.
- Save the exact text that was sent. View email reads it from the sends table and never builds it again.
- Correcting the GP email changes this request only, never the surgery.
- Medspoint does not send portal requests. Mark as sent only records what staff did.

**NHS number and privacy**
- The email holds the full NHS number, but a user without `patients.view_nhs_number` sees only the last 4 digits. Mask it inside `message_text` in `/sends` too, as well as on the request, the patient search and in events.
- Keep names, NHS numbers and medicines out of the email subject, URLs and logs. Mail server errors can repeat the address or message, so save a short reason, not the raw error.
- Riders get 403 on every endpoint here.

**Decisions**
- The server works out the status from the medicines. Never accept a status from the client.
- Save all medicines, the status and the event in one transaction, or nothing.
- Check `version` in the update itself (`where version = ?`). No rows updated means 409 `version_conflict`.
- An approval never creates an order. Staff choose Enter order after the prescription arrives in RXWeb.
- Correcting a decision keeps the old one in the events, and is refused once an order exists.

**Other**
- Refuse eRD and inactive patients on the server, for create and copy, not only on screen 39.
- If the patient record is linked, save on its main record.
- Never delete requests, sends or events. Do not expose `BaseRepository::delete()`.
- Do not add a late, overdue or follow-up label, reminder or job. GP-33 was removed on purpose. "Waiting: 4 days" is only information.

## What can be built now

This module reads from modules that may not exist yet. Do not create stand-in tables or sample rows for them.

| Needs | For | Without it |
| --- | --- | --- |
| Permissions (`auth-module`) | everything | Build it first |
| Patients, GP surgeries, GPs (`patients-module`) | everything | Build it first |
| Medicines | choosing a medicine, strength and unit: GP-14, 17 | Requests cannot be created. Ask the user how to continue |
| Orders | end dates (GP-20, 47 to 50), the synchronisation flag (GP-51 to 54), Enter order (GP-41, 42, 45) | Treat end dates as unknown: one group, no Too early warning. Leave the flag out |
| Reminders | first reminder date (GP-20), GP-09 and GP-15 | Built on 1 January 2027 |
| nhs.net account | real sending: GP-22, 25 | Build and test with `Mail::fake()`. Never say that sending works until it has been tried with the real account |

List what is left out in the summary, with its GP IDs.

## Using GP requests from another module

- Patients: the GP requests tab uses this module's search, filtered by patient, with the same actions. Include linked records.
- Reminders: start a request through this module's service with the reminder ID and its medicines.
- Orders: save the ID of the request on the order, and take only the approved medicines.
