# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | **The tab SMS and email controls messages that do not exist.** | Only reminder emails are built. No delivery message, no SMS | Build the tab GP surgeries now. Build the second tab together with the first delivery message, with only the rows that work. **Ask the user** | 1 Jan 2027: only the reminder is on the tab, which is called "Messages to patients". Not confirmed |
| A2 | GP surgeries are in Patients, with a page in the group Pharmacy | | Leave the backend there. Move the page to Settings | 1 Jan 2027: built |
| A3 | Where is the history of settings kept? | Reminder settings have a table, the forecast only the last person, surgeries nothing | If Activity logs is built soon, only there. Otherwise a table | 1 Jan 2027: surgeries and GPs have `gp_surgery_events`. The message settings are still open. message settings only in `activity_logs` |

## B. Gaps and contradictions

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | **The email address.** 173 has no asterisk and the examples are `example.com`. The code needs an nhs.net address, because GP requests with patient details go there | Keep it required and nhs.net. If the client wants surgeries without email, allow an empty one, and staff use the GP online portal. Never another domain. **Ask the user** | 1 Jan 2027: required and nhs.net. Not confirmed |
| B2 | **One GP for each surgery** on 172 and 173. The code has several, and patients point to one of them | Keep several. The form has the first GP when adding. When editing, show all | 1 Jan 2027: built as suggested, not confirmed by the user or client |
| B3 | GP name is required on 173. Patients can have a surgery without a GP today | Required for new surgeries. Old ones without a GP can still be edited | 1 Jan 2027: built |
| B4 | The heading "GP email address" means the address of the surgery. There is one for all its GPs | As drawn, and a help text "Emails for all GPs of this surgery go here" | 1 Jan 2027: built |
| B5 | Two surgeries with the same name are possible: there is no unique index | Refuse the same name with the same address. Chains use one name in many places, so the name alone is not enough | 1 Jan 2027: built. No unique index, so two people at the same moment can still add the same one |
| B6 | "Medspoint sends an SMS first", but both boxes are ticked. It can be read as "both are sent" | One message, as the text says. The help text stays below the table | |
| B7 | The reminder can be switched off here and has its own page | The switch here is above the other. The Reminders page says so when it is off | 1 Jan 2027: built |
| B8 | Is "New delivery date" also for a date that staff change before the delivery fails? | No, as written: only after a failed delivery. Ask the client, because the patient would not know about the change | |
| B9 | No message for a cancelled or failed delivery | None. Ask the client | |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Which SMS provider? Who signs the contract for processing patient data, and who pays for each SMS? | No SMS. Do not add a package | |
| C2 | Is consent needed for SMS and email, and how does a patient stop them? `patients-module` D7 asks the same. **Ask a data protection expert** | No delivery messages to real patients | |
| C3 | What may an SMS say? A name and "pharmacy" already tell something about a person's health | No name, medicine or address. The text has to be agreed | |
| C4 | At which hours may messages go? | 08:00 to 20:00, as the reminders | |
| C5 | Must a second person agree to a new address of a surgery? | No, but the change is recorded | |

## D. Security findings in the code today

Found on 1 January 2027 while this skill was written, by reading the code. Ask before fixing the open ones.

| # | Level | Finding | Where | Fix | Decision |
| --- | --- | --- | --- | --- | --- |
| D1 | MEDIUM | **Changes of a GP surgery leave no record.** An Administrator, or somebody at their open computer, can change the address that gets NHS numbers and medicines to another nhs.net mailbox. Nobody can see later who did it, or what it was | `GpSurgeryService::edit()` and `editGp()` do not even get the user | SET-14 | 1 Jan 2027: fixed, `gp_surgery_events` |
| D2 | LOW | The forecast buffer keeps only the last person, not the old value | `InventorySettingsRepository::save()` | Record the old value | 1 Jan 2027: fixed, old value in `activity_logs` |
| D3 | LOW | Surgery writes have only the general limit of 120 a minute. Other writes have their own | `Patients/Routes/api.php` | `setting-writes` | 1 Jan 2027: fixed |

Checked and found sound: the address is limited to nhs.net when a surgery is saved, and again when the email is sent. Writing needs `settings.manage`. The mailers for GPs and patients need an encrypted connection.
