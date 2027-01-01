# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | **Where does the page read from?** | 16 places in different forms. `riders-module` A3 expected only `auth_events` | One new table `activity_logs`, written in the same transaction. It costs a second write for each action, and work in every module. The other way, a UNION over the old tables, needs no new writes, but has no role of that time, no history of the forecast settings, and gets slow. **Ask the user**, then write a decision in `docs/decisions/` | 1 Jan 2027: one table, `docs/decisions/0002-one-table-for-activity-logs.md` |
| A2 | Actions that leave no record | The forecast settings keep only the last person | Add it with the recorder | 1 Jan 2027: medicines and GP surgeries are recorded now. forecast settings are recorded too |
| A3 | Build it all at once, or module by module? | | The recorder and page first, with Account, Users and roles, Riders and Settings. Then the others. Until all are in, the page says which modules are included: a gap must not look like "nothing happened" | 1 Jan 2027: all modules at once |

## B. Gaps and contradictions

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | **180 shows "exactly what was changed".** For a patient that would copy names, addresses and NHS numbers into a second place | Values only for listed fields. Patient details say "Changed", and the patient's own history has them | 1 Jan 2027: built as suggested, not confirmed by the user or client |
| B2 | **"Entries cannot be changed or deleted", but SRS 01 keeps them for 12 months.** `auth-module` B3 asks who removes them | Nobody in Medspoint. A scheduled command with its own database user removes entries older than the limit, and nothing else. Until the client answers, remove nothing | 1 Jan 2027: nothing is removed |
| B3 | Show what happened before this module existed? | No. The old tables keep it | 1 Jan 2027: not shown |
| B4 | Is a failed login "activity"? 178 shows only "Logged in" | Yes. It is the first sign of an attack. An unknown address is never shown | 1 Jan 2027: built |
| B5 | A rider's entry says module "Deliveries" on 178. The menu has "Delivery requests" | "Deliveries" in the log for both | 1 Jan 2027: built |
| B6 | Does an Administrator see what other Administrators do? | Yes, and cannot hide their own | 1 Jan 2027: built |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | How long must the log be kept? Rules for health records may ask for longer than 12 months. **Ask a data protection expert** | Keep everything | |
| C2 | Must Medspoint also record who **opened** a patient's record? Many health services require it, and the wireframes do not show it | Not recorded. Tell the client clearly that the log cannot answer "who looked at this patient?" | |
| C3 | Who checks the log, and how often? | Nobody is told about anything. No alerts | |
| C4 | Must staff know that their work is recorded? | Recommend a line in the staff privacy notice | |

## D. Security findings in the code today

Found on 1 January 2027 while this skill was written, by reading the code. Ask before fixing the open ones.

| # | Level | Finding | Where | Fix | Decision |
| --- | --- | --- | --- | --- | --- |
| D1 | MEDIUM | **Some changes leave no record of who made them:** editing a medicine, and adding or editing a GP surgery or GP. For a medicine only the person who added it is known | `MedicineService::edit()`, `GpSurgeryService` | LOG-01 for these first | 1 Jan 2027: fixed, `medicine_events` and `gp_surgery_events` |
| D2 | LOW | `AuthEvent` says that rows are only ever added, but does not refuse changing or deleting. The other history models refuse both | `Authentication/Models/AuthEvent.php` | Refuse `updating` and `deleting` | 1 Jan 2027: fixed |
| D3 | LOW | `patient_exports.filters` can hold a typed NHS number, as its comment says | `PatientExportRepository` | Never show `filters` here. Mask the search text when it is saved | |

Checked and found sound: the other history models refuse changing and deleting. Events are saved in the transaction of the change in the services that were read. `auth_events` never holds a typed unknown address, password, PIN or token.
