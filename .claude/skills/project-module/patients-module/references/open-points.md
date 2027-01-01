# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 31 December 2026; check them again before relying on them.

Decisions dated 31 December 2026 were taken by the developer while building the module, from the recommendations here. The client has not confirmed them.

## A. The SRS and the code disagree

Decisions shared with the `auth-module` skill are recorded in its open-points.md. Check there first.

| # | Topic | SRS | Code | Recommendation | Decision |
| --- | --- | --- | --- | --- | --- |
| A1 | Needs from authentication | Permission codes, user types, uuid `users.id` | No permission tables or checks; `users.id` is an auto-increment integer | Build permissions and settle the ID type first (auth A3). `created_by`, `changed_by` and others must match it | 31 Dec 2026: done in the authentication module: permission codes, user types and uuid `users.id` |
| A2 | Database | PostgreSQL, tested on version 16 | MySQL in `.env.example`; tests use SQLite | Settle auth A2 first. MySQL has no partial unique index, which the "one active primary address" rule needs. There, use a generated column that holds `patient_id` only for the active primary row, with a unique index | 31 Dec 2026: MySQL, with the generated column `primary_for_patient_id` and a unique index |
| A3 | JSON names | camelCase | snake_case | Same choice as auth A8. This is the second module, so decide it now | 31 Dec 2026: snake_case |
| A4 | Error format | `nhs_number_used`, `version_conflict` in the SRS 01 format | `ApiResponse` with `code` and `errors`; the only existing code is upper case, `UNAUTHENTICATED` | Keep `ApiResponse`; put the other patient's ID in `errors`. Pick one letter case for codes | 31 Dec 2026: `ApiResponse`, upper-case codes, other patient in `errors.patient` |
| A5 | Excel export | CSV or xlsx | No spreadsheet package in `composer.json` | CSV needs none. Ask before adding a package for xlsx | 31 Dec 2026: both formats, written by `App\Shared\Support\SpreadsheetFile` with PHP's own zip extension. No package |
| A6 | Admin layout | Sidebar and top bar on every screen | Only `PublicLayout` and `AuthenticationLayout` | Build one shared admin layout in `frontend/src/layouts/`, not inside this module | 31 Dec 2026: `AdminLayout` with `AdminSidebar`; items are in `components/layout/navigation.js` and appear when their module exists |

## B. The SRS and the two wireframe files disagree

The SRS says it was checked against "V2", but some of its text matches the older PDF. The v2 PDF looks newer. Use v2 unless the user says otherwise.

| # | Point | Older PDF | v2 PDF | Use for now | Decision |
| --- | --- | --- | --- | --- | --- |
| B1 | Next reminder for eRD patients | A date | A dash | A dash. The SRS rules out reminders only for One-off, so confirm it | 31 Dec 2026: a dash for everybody until the Reminders module exists. 1 Jan 2027: built, eRD patients get a dash |
| B2 | Email hint | "Used if SMS cannot be sent", as in the SRS | "For reminders and messages" | v2 | 31 Dec 2026: v2 |
| B3 | "Order from" value | Phone | "Pharmacy staff" on 14, 15 and 17, still "Phone" on 23 to 25 | Decide in the Orders module | 31 Dec 2026: "Pharmacy staff" everywhere, as on the Orders wireframes. The client has not confirmed it |
| B4 | Channel of the ORD-1190 reminder on 19 | SMS | Email | v2, which matches screen 18. The SRS lists this as open, but v2 has fixed it | |
| B5 | Product name | MedPoint, as in the SRS | Medspoint | Same choice as auth A12. The repository says "MedsPoint" | |
| B6 | GP request screens 28 to 32 | Present | Missing | Ask in the GP requests module whether they still apply | |

## C. Gaps and contradictions in the SRS

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| C1 | PAT-08 orders by patient ID, but `PT-10000` sorts before `PT-1001` as text | Add a number column that the code is made from, and order by it. Take the number safely when two people save at once | 31 Dec 2026: built as suggested: `code_number`, taken from `number_sequences` |
| C2 | "GP" filter: surgery or doctor? The list shows the doctor, who is optional | Filter by doctor, grouped under surgery. Show the surgery in the list when there is no doctor | 31 Dec 2026: built as suggested, and a whole surgery can be chosen too |
| C3 | PAT-33 allows removing the only address, but an address is required on Add and Edit | Allow it, with the "No address" flag. Edit patient then asks for an address | 31 Dec 2026: built as suggested |
| C4 | Edit patient shows one address, but a patient can have several | It edits the primary address. The others are edited from the record | 31 Dec 2026: built as suggested |
| C5 | Nothing says how to open the Link dialog | Click the "Duplicate" flag, in the list and on the record | 31 Dec 2026: built as suggested |
| C6 | More than one possible duplicate; the dialog shows two records | Show the pairs one after another | 31 Dec 2026: built as suggested |
| C7 | The body of `/link` and `/not-duplicate`, and which `{id}` the DELETE uses, are not given | POST: any one record as `{id}`, the other's ID in the body, and the server picks the main one. DELETE: the linked record's `{id}` | 31 Dec 2026: built as suggested |
| C8 | No way to list which records are linked, needed to undo a link | Return the linked records (ID and code) in `GET /patients/{id}` | 31 Dec 2026: built as suggested: `linked_records` |
| C9 | Which NHS number, address and status does a linked profile show? | The main record's. List the other record's addresses too. Its NHS number stays reserved | 31 Dec 2026: built as suggested. A search that matches the linked record finds the main one |
| C10 | Linking when one record is inactive, or marking a main record inactive | The main record's status counts for the whole profile | 31 Dec 2026: built as suggested. A linked record itself is read-only |
| C11 | Do inactive patients count as duplicates? | Yes, so that nobody adds a patient again instead of making them active | 31 Dec 2026: built as suggested |
| C12 | Is the postcode in PAT-43 the primary one or any? | Any active address | 31 Dec 2026: built as suggested |
| C13 | Does `version` go up for address, status and link changes? | Yes for all, but only Edit patient sends and checks it | 31 Dec 2026: built as suggested |
| C14 | The used NHS number error tells a dispatcher whose number it is, although they cannot search by it | Accept: they must type the full number, and the error prevents duplicates. Limit the request rate | 31 Dec 2026: accepted. 30 writes a minute for each user |
| C15 | Can a dispatcher add a patient, which means typing a full NHS number? | Yes as written. It is masked after saving | 31 Dec 2026: built as written |
| C16 | Does the export show NHS numbers? The columns are not listed | Same columns as the list. Mask unless the user also has `patients.view_nhs_number` | 31 Dec 2026: built as suggested, without Next reminder until that module exists. 1 Jan 2027: changed to the columns of the import template, then Patient ID and Status |
| C17 | Is adding a patient a row in the change history? | No. "Added by" on the record shows it (PAT-18) | 31 Dec 2026: built as suggested |
| C18 | Which note does the patient change through the secure link: the record's or the delivery's? Screen 20 shows it without a delivery number | The delivery's only, given PAT-52. Decide in the Deliveries module | |
| C19 | Screen 13 shows "After delivery" for a patient with no order; screen 08 shows a dash for one | A dash until there is an order | 31 Dec 2026: a dash until the Orders and Reminders modules exist |
| C20 | PAT-53: the second save would get the "already used" error | Disable the button while saving. The unique index covers the rest | 31 Dec 2026: built as suggested |
| C21 | No message for a surgery name or GP that already exists, or for removing the last GP of a surgery | Ask for wording when building Settings | 31 Dec 2026: repeated names are allowed. A GP or surgery is made inactive, never removed |
| C22 | An inactive GP is not covered; PAT-49 names only surgeries | Same rule as surgeries | 31 Dec 2026: built as suggested |
| C23 | Import was removed from the project, but staff need to add many patients at once | A template, a check before saving, and Administrators only | 1 Jan 2027: brought back by the developer and built as suggested. The client has not confirmed it |

## D. Questions for the client (SRS section 8)

Use the current answer until the client replies. The module was built with these answers on 31 December 2026; the client has confirmed none of them.

| # | Question | Use for now | Decision |
| --- | --- | --- | --- |
| D1 | Is the NHS number required for every patient? | Required | |
| D2 | Store the date of birth? A GP may need it | Not stored | |
| D3 | How can two records share an NHS number? Screen 12 blocks it, screen 27 shows it | Blocked. Duplicates are found by name and postcode, or by mobile | |
| D4 | Can a patient be saved without an address? | No. The flag stays as a safety check | |
| D5 | Must staff also correct RXWeb after an edit? | Editing is allowed, with no update to RXWeb | |
| D6 | SMS or email first? | SMS, then email, for deliveries. Reminders follow their own setting | |
| D7 | Is consent needed for SMS and email? | No consent field. Needs a data protection expert | |
| D8 | Who can mark a patient inactive or active? | Administrator, Pharmacy staff, and Dispatcher until D9 | |
| D9 | What can a dispatcher do here? | As Pharmacy staff, without full NHS numbers or export | |
| D10 | How long are inactive records kept? | No end date. Needs a data protection expert | |
| D11 | What about a patient with only a landline? | Mobile is required, so they cannot be saved | |
| D12 | Does the rider see the contact number? | Not sent | |
| D13 | Has the client signed off the V2 wireframes? | Build as drawn | |
