---
name: activity-logs-module
description: Requirements and build guide for the MedsPoint activity logs module (Users, roles, settings and activity logs wireframes, F21 and screens 178 to 180). Use whenever work touches the Activity logs page, who did what and when, the audit trail, values before and after a change, filters by user, module, action or date, how long history is kept, or the auth_events table and the other event tables as a source of history, in backend/ or frontend/, and when any module adds an action, an event type or a history row that an Administrator must be able to see.
---

# Activity logs module

Each action in Medspoint leaves a record: who, which role, when, in which module, on which record, and what was changed. An Administrator can read it, and nobody can change it.

**In scope:** saving the record of each action, the Activity logs page with search and filters, and the page of one entry with values before and after.

**Out of scope:** the histories on other pages (changes of a patient, timeline of a delivery, stock movements), which stay as they are, technical error logs, and exports of the log.

## Sources

1. **"Medspoint - Users, roles, settings and activity logs wireframes.pdf"**, received on 1 January 2027: F21 and screens 178 to 180
2. `auth-module`: AUTH-42, the table `auth_events`, and 12 months of history. From SRS 01, which covers only logins and users

The LOG IDs, the table and the endpoints were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): LOG-01 to LOG-27, permissions, filters, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): table, endpoints, the map from events to entries, what may be stored, steps
- [references/screens.md](references/screens.md): screens F21 and 178 to 180, and cases that are not drawn
- [references/open-points.md](references/open-points.md): contradictions, security findings, questions for the user and client

## Workflow

1. **Find the LOG IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/ActivityLogs/` and `frontend/src/modules/activity-logs/`, then at the map in data-and-api.md.
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. A1 (one new table, or reading the old ones) decides everything else. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `ActivityLogs` to `DomainServiceProvider`. Write `docs/decisions/` for A1. First the recorder, then one module after the other, then the page.
5. **Test** each LOG ID in `backend/tests/Feature/ActivityLogs/`, using the acceptance tests in requirements.md. Run the full suite, because every module writes here.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/activity_logs.php`.

## Rules that are easy to break

**A true record**
- Write the entry in the same transaction as the change. Both are saved, or neither. Not in a queued job, and not in `afterCommit()`.
- The person, role, time and values come from the server.
- Copy the person's name and role, and the name of the record, into the entry. A role that changes later must not change the past.
- One action of a person is one entry. Many write two or three events: see "One action, one entry" in data-and-api.md.
- What the system does has no person. Show "Medspoint", and never the last person who was signed in.

**Nobody changes it**
- No endpoint writes, changes or deletes an entry. The model refuses `updating` and `deleting`.
- A query such as `DB::table()->delete()` goes past the model. On a live system the database user of the application should not have UPDATE and DELETE on this table (open point B2).

**What may not be in an entry**
- Never: password, PIN, token, link, barcode photo, full NHS number, medicine, message text, or what somebody typed in a search.
- **Only listed fields get their values stored.** For every other field store its name and "Changed". A list of forbidden fields would miss the next new field.
- The log collects data from every module in one place, and it stays for a year. So patient details are not copied: the entry has the patient ID such as PT-1001, and the patient's own history has the values, with its own permission.
- `details` of the old event tables hold medicines and addresses. Never pass them on as they are.

**Reading**
- `activity_logs.view` on each endpoint. Riders get 401 or 403.
- The link to a record opens only with the permission of that module.
- Values are free text that somebody typed. Show them as text, never with `v-html`.
- Search is a POST, so that names stay out of web addresses.

**Speed**
- This is the table that grows fastest. Each filter needs an index, the date is always limited, and the list does not load `changes`.

## What can be built now

Checked on 1 January 2027. Do not create stand-in rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Permission `activity_logs.view` | built, unused | everything | |
| Events of sign in, riders, orders, GP requests, deliveries, lists, reminders | built, in separate tables | their entries | |
| History of patients, exports, imports, stock | built, in other forms | their entries | |
| History of medicines, GP surgeries and GPs | built, `medicine_events` and `gp_surgery_events` | their entries | |
| History of the forecast settings | **only the last person** | their entries | Old values cannot be shown. Add it with the recorder |
| Users and roles, Settings | built | "Changed role" on 180 | |
| Rider app | not built | the rider's entries | The map has their place |

**State:** built on 1 January 2027 in `backend/app/Domains/ActivityLogs/` and `frontend/src/modules/activity-logs/`, with entries from every module. Endpoints: `docs/modules/ActivityLogs.md`. `RouteCoverageTest` has the map of routes and actions. Left out: removing old entries, who opened a record, and alerts.

List what is left out in the summary, with its LOG IDs.

## Recording an action from another module

1. Find the place where the module saves its own event, inside its transaction.
2. Add a case to `ActivityAction` with its module and words, such as "Confirmed return".
3. Call `ActivityRecorder::record()` with the person, action, record and changed fields.
4. List the fields whose values may be stored. Leave out patient data, medicines and free text.
5. Test that one action makes one entry, and that no NHS number or medicine is in it.
