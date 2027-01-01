---
name: patients-module
description: Requirements and build guide for the MedsPoint patients and customers module (SRS 02 and the V2 wireframes). Use whenever work touches the patient list, patient search, filters or export, adding, viewing or editing a patient, NHS numbers and their masking, delivery addresses, marking a patient inactive or active, linking duplicate records, patient change history, prescription type, or GP surgeries and GPs, in backend/ or frontend/, and when another module (orders, GP requests, reminders, deliveries, messages, rider app) reads or points to a patient.
---

# Patients and customers module

A patient and a customer are the same record. Staff copy the details from RXWeb by hand, because RXWeb has no API. Orders, GP requests, reminders and deliveries all start from this record.

**In scope:** list, search, filters, export, import from a file, add, view, edit, delivery addresses, inactive and active, linking duplicates, change history, GP surgeries and GPs.

**Out of scope:** RXWeb sync and a patient login were removed from the project. Import was removed too, and brought back on 1 January 2027 (open point C23). Orders, deliveries, GP requests, reminders, messages and the secure link belong to other modules. The patient record only lists them.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): fields and validation, PAT-01 to PAT-60, permissions, messages, privacy, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, database rules, endpoints, test NHS numbers
- [references/screens.md](references/screens.md): wireframe screens 08 to 27, and screens with no design
- [references/open-points.md](references/open-points.md): where the sources and the code disagree, gaps in the SRS, questions for the client

## Workflow

1. **Find the PAT IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Patients/` and `frontend/src/modules/patients/`. This module needs permission checks and the final `users.id` type from the `auth-module` skill. If they are not built, tell the user before writing migrations.
3. **Check open-points.md.** If the task depends on an undecided conflict, ask the user before writing code, with the recommendation given there. Ask only about conflicts that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add the domain to `DomainServiceProvider`.
5. **Test** each PAT ID in `backend/tests/Feature/Patients/`, using the acceptance tests in requirements.md. Run the full suite.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "Proposed" still need client approval. Build them as written, but keep their numbers, such as the page size, in one config file.

## Rules that are easy to break

**NHS number**
- Mask it on the server. Without `patients.view_nhs_number`, the API returns only the last 4 digits everywhere: list, record, link screen and change history. Never send the full number and hide it in Vue.
- The same users cannot search by NHS number. Leave it out of their query, or they can find a number by trying digits. Refuse a change to it on edit, even if the request sends one.
- Keep it out of URLs and logs. Search is a POST for this reason. Laravel's `QueryException` message contains the bound values, so an unhandled duplicate-key error writes the number to the log. Catch it and return the 409.
- The rider API never returns the NHS number, email, GP details, prescription type or medicines.

**Saving**
- Validate and store one format: NHS number as 10 digits, mobile as `+447700900123`, postcode in capitals with one space. Search input needs the same treatment: `07700` must match `+447700`.
- The unique index decides whether an NHS number is used, not a check before saving. Both must give the same 409.
- Check `version` in the update itself (`where version = ?`), not with a read first. No rows updated means 409 `version_conflict`.
- Save a change and its `patient_changes` rows in one transaction, one row per changed field. Unchanged fields get no row.
- A GP must belong to the chosen surgery. Changing the surgery clears the GP.

**Never delete**
- No route, job or cascade deletes rows in `patients` or `patient_changes`. Do not expose `BaseRepository::delete()`. Removing an address sets `is_active` to false.
- Deliveries copy the address and the delivery note when they are created, so later edits do not change them.

**List and duplicates**
- Leave linked records out of the list, the export and the duplicate check.
- Work out the "Duplicate" and "No address" flags for the whole page in one query, not once per row.
- `PT-10000` sorts before `PT-1001` as text. Order by a number.
- The list and the export must use the same query, so that the export matches the filters.

**Inactive patients**
- Refuse new orders, GP requests and delivery requests on the server, not only by disabling buttons. An open delivery continues.
- Making a patient active again does not restart old reminders.

**Export**
- Check `patients.export` on the server and write the `patient_exports` row for every export.
- Stream the file, or delete it straight after download.
- Escape text cells that start with `=`, `+`, `-` or `@`, which Excel can run as formulas. Keep NHS and phone numbers as text.

## Data from modules that do not exist yet

Do not create stand-in tables or sample rows for orders, deliveries, GP requests, reminders or messages. Delivery requests were built on 1 January 2027 (`delivery-requests-module`), which finished PAT-34, 36, 39 and 52 for deliveries. Until each other module is built, show its tab with an empty state, "None" for the current delivery and a dash for the next reminder. List these gaps in the summary, with the PAT IDs that cannot be finished yet: 09, 27, 34, 36, 37, 39, 41, 50, 51 and 52 depend on other modules, in whole or in part.

## Using patients from another module

- Point to `patients.id`, never to the NHS number or patient code.
- If the record is linked, save on its main record (`linked_to_patient_id`).
- Call the patients service to check that the patient is active and has an address. Do not repeat the rules.
- When listing by patient, include rows that belong to its linked records.
