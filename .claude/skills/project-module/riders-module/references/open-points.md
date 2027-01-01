# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md: snake_case JSON, upper-case error codes, MySQL with SQLite in tests.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | Who creates `rider_profiles`? `auth-module` describes it, and its open point B12 leaves deactivation to this module | The table does not exist | This module creates the table and the staff endpoints. Authentication adds rider sign in and Choose a new PIN later | |
| A2 | The PIN cannot be used until rider sign in exists | No rider endpoints are built | Build the staff side first. Tell the user that the PIN does nothing yet | |
| A3 | Where do rider events go? | `auth_events` has codes for users | `auth_events`. Riders are users, and Activity logs will read one table | |

## B. Gaps and contradictions

Settle B1 before the migration.

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | Is availability one switch, or a choice for each day? 85 says "Availability **today**". 97 shows Sam Carter available on 28/12, and 103 not available on 22/12. But F10 says "riders who are ON" and "if a rider goes OFF later", and the times fit one switch: 98 is at 12:20, Sam cancels for a vehicle problem at 12:40, and 105 is at 12:45 | One switch, `is_available`. It means "can get deliveries now", for every date. If the client wants to plan days off, add a table with one row for each rider and date. **Ask the user** | |
| B2 | A rider with open deliveries becomes inactive through the Status field on 86, which shows no check | The same check as 89, in the same service method | |
| B3 | 89 says "Reassign them first", but a delivery that is out for delivery cannot be reassigned (103 shows no button) | It still blocks. The rider must finish or fail it first. Say so when all the open ones are out: "Wait until they are finished." | |
| B4 | Add rider has a Status field. Why add an inactive rider? | Build as drawn. An inactive new rider gets no PIN to hand over: the PIN is made when they become active. `pin_hash` is required, so save the hash of a random PIN that nobody sees | |
| B5 | The list shows only "Set" and "Locked". A rider who never signed in has neither | A third text, "Temporary" | |
| B6 | No screen for making a rider active again. `auth-module` says they get a new temporary PIN | "Mark active" on the page of an inactive rider, then the box of 88 | |
| B7 | Can a rider with a locked PIN get deliveries? On 97, Nadia Ali has 2, and on 81 her PIN is locked | Yes, because staff can reset it. Show "PIN locked" beside the name on 98 | |
| B8 | Rider IDs follow each other, and 5 wrong PINs lock a rider until staff reset it. Someone who can reach the sign in can lock every rider on purpose. Settle it with rider sign in, in `auth-module` | Keep the lock. Count failures for each network address too, with `AddressLimiter` (20 in 15 minutes), and tell staff when several riders are locked at once | |
| B9 | A temporary PIN never expires | End it after 72 hours, as the invite link of staff, and then staff reset it. Needs a column `pin_expires_at` | |
| B10 | A PIN of 6 digits has only a million values. If the database leaks, every hash can be guessed quickly, also with Argon2id | Mix the PIN with a secret key from the server's settings before hashing (HMAC). The key is not in the database. Decide before the first real rider: later, every PIN must be reset | |
| B11 | Two riders with the same contact number | Allowed. Show a note, and do not refuse (N) | |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | What is different for a freelance rider? The wireframes treat both the same, except for the label | Only the label | |
| C2 | May all three staff types add riders and reset PINs? `auth-module` C5 asks the same | Yes | |
| C3 | How do staff give the PIN to a rider who is not at the pharmacy? By phone or message, anyone could ask for it | Staff decide. Ask for a rule on checking who it is | |
| C4 | How long are the details of former riders kept? | Kept | |
| C5 | Do riders need a vehicle, a licence or a DBS check on record? Not in any source | Not built | |
