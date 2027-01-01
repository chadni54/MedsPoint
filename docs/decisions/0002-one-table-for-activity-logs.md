# 0002. One table for activity logs

Status: accepted, client questions open
Date: 2027-01-01

- **Proposal:** Every module writes one row to `activity_logs` for each action, in the transaction that saves the change.
- **Why:** The histories of the modules are in many tables with different forms. A query over all of them has no role of that time and gets slow.
- **How it works:** `ActivityRecorder::record()` refuses to run outside a transaction, so a change and its entry are saved together or not at all. Most modules call it in their event repository. `ActivityFields` lists the fields whose values may be kept. Every other field says only "Changed".
- **Affected files or modules:** `backend/app/Domains/ActivityLogs/`, and the event repositories or services of every module that changes data.
- **Security:** The model refuses changes and deletes, and there is no endpoint for them. No patient details, notes, medicines or secrets are stored. Somebody with direct access to the database can still change rows.
- **Performance:** One more insert for each action. The list reads with indexes on time, user, module and action, and always has a limit of days.
- **Disadvantages:** The text search reads every row of the chosen days. Modules keep their own histories too, because those have details that the log must not have.
- **Future maintenance:** `RouteCoverageTest` fails when a route that changes something has no entry and no reason. Nothing removes old rows: the client must say how long they are kept. Who opened a patient's record is not logged.
