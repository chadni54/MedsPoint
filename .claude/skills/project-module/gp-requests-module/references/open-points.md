# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 31 December 2026; check them again before relying on them.

## A. The SRS and the code disagree, or the code is missing

Decisions shared with the `auth-module` and `patients-module` skills are recorded in their open-points.md. Check there first.

| # | Topic | SRS | Code | Recommendation | Decision |
| --- | --- | --- | --- | --- | --- |
| A1 | Modules this one needs | Patients, GP surgeries, permissions, medicines, reminders, orders | Only a basic Authentication module | Build permissions and Patients first. See "What can be built now" in SKILL.md for the rest | |
| A2 | Database | PostgreSQL | MySQL in `.env.example`; tests use SQLite | Settle auth A2 first. "One queued send per request" and "one open flag per patient" need a partial unique index, which MySQL does not have. There, use a generated column, as in patients A2 | |
| A3 | JSON names, error codes | camelCase, `version_conflict` | snake_case, `ApiResponse` | Same choice as auth A7, A8 and patients A4 | |
| A4 | Email | The pharmacy's nhs.net account | `MAIL_MAILER=log`, which writes the whole email, with the NHS number, to the log | Fine with test data only. Production must refuse to send GP email through the `log` mailer. Use a separate mailer for nhs.net, so that other emails do not go through it | |
| A5 | Time zone | Dates as staff see them | App time zone is UTC | Work out "today" in Europe/London. In summer, UTC is a day behind between midnight and 01:00 | |

## B. Gaps and contradictions in the SRS and wireframes

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | No screen shows how staff choose the medicines. 39 selects a patient, and 28c already has groups, with no Save button and no "Order from" | Fill 28c from the patient's current Repeat medicines, with Order from set to Pharmacy staff. "Check and send" saves all groups, then opens that one on 28. With no earlier supply, open an empty 28 | |
| B2 | What shows while an email is waiting or being tried again, for up to 15 minutes? There are only six statuses, and screen 30 confirms at once | Keep the status until the mail server accepts the email. Show "Sending", block edits and a second send, and show the message of screen 30 only when it is accepted | |
| B3 | "Comes back later": nothing says how Medspoint learns that an email bounced | Needs access to the nhs.net mailbox. Until decided, only refusals while sending are found. Tell the user about this gap | |
| B4 | The tab counts must add up to All (test for GP-01), but Pending ignores the 30 day filter (GP-06) and All does not | Always include Pending requests, on All too | |
| B5 | A Sent or Email failed request older than 30 days disappears from the list, and there is no follow-up (GP-33), so nobody may see it again | Apply the 30 day start only to decided requests. This also settles B4 | |
| B6 | Save as Pending does not check every field (GP-18), but `source`, surgery and quantity are required columns. Screen 29 shows a saved request with no source | Save as Pending requires complete medicine rows and a surgery. Let `source` be empty until sent | |
| B7 | The short supply email lists "Omeprazole 20 mg, 28 capsules" and also asks for 21 days. The GP cannot tell if it is instead of the 28 or extra | Ask a pharmacist before building GP-53. Suggested: the short supply replaces the normal quantity | |
| B8 | 28d lists every medicine, also ones from other groups. Are those part of this request, and what happens to their own Pending requests? | Show them, but save only this group's items. Leave the others as they are, and settle this with B7 | |
| B9 | The short supply text: part of `message_to_gp` (screen 28d, limit 500) or added by the template (SRS 4.7)? Doing both repeats it | Put it in the message field, where staff can see it. Do not add it again in the template. Many medicines can pass 500 characters, so show the error rather than cut it | |
| B10 | After Dismiss, the condition in GP-52 is still true, so the flag would come straight back | Raise a new flag only when a newer supply also meets the rule. The same after `requested` | |
| B11 | "Each of the last 2 supplies" is not defined when every medicine has its own orders | Compare the latest end date of each Repeat medicine, then the one before it. Both sets must span more than 7 days. Note that a difference of exactly 7 days gives separate requests but no flag | |
| B12 | When is the flag checked, and where does it show? Only 28c shows it | Check when an order is saved. Show it on 28c and on the patient record | |
| B13 | Next action for a decided request: section 2.3 says Enter order or Tell the patient, screen 36 shows View | View on the main list, Enter order on the patient tab and details, as drawn | |
| B14 | Both "Review due" and "Too early" apply | Show Review due in the list and both boxes on the request | |
| B15 | Screen 37 says to send the oldest first, but lists the newest first | Order as drawn, or ask to reverse it. Do not mix the two | |
| B16 | A medicine is added on 28 that ends outside the 7 days | Say so and offer a separate request. Do not split without asking | |
| B17 | GP-50: the added medicine can end before the ones in the Pending request, so the 7 days move | Allow it only if all end dates still fit in 7 days. Then work out `due_date` and `send_from` again | |
| B18 | A medicine with no end date joins the first request, without a warning, but that request can itself be too early | Show the warning for the dated medicines. Staff can still send | |
| B19 | `send_from` and end dates are stored, but a new order or a changed reminder setting can make them old | Work them out again when a Pending request is opened or edited. Fix them when it is sent | |
| B20 | Two errors for a bad GP email: section 3 and section 4.6 | "Enter a valid email address." when it is not an email, "Enter an nhs.net address..." for another domain | |
| B21 | GP name is optional, but the email says "Dear Dr. ..." and the messages name the GP | Use the surgery name. Ask for wording | |
| B22 | `quantity_unit` is required, but the form has no unit. `strength` is required, but "Salbutamol inhaler" has none | Take the unit from the medicines list. Allow an empty strength, and make sure the unique rule still works with it | |
| B23 | Can a One-off patient have a GP request? Only eRD is blocked | Allow it until answered | |
| B24 | The patient becomes inactive or eRD while a request is Pending | Refuse to send, with the inactive or eRD message | |
| B25 | The patient's own surgery is inactive (PAT-49) | Staff must choose an active one before sending | |
| B26 | Email failed: may the medicines be changed? GP-30 says not after sending | No, only the GP email and the sending method. The email may have been read before a late failure | |
| B27 | `sent_on` after an email fails late, then is sent again | The date of the last successful send. Clear it on Email failed; the sends table keeps the old one | |
| B28 | A decision is corrected after the patient was told, or after Create new request | If the rejected medicines changed, clear `patient_told_at` and keep it in the history. Warn if a copied request exists | |
| B29 | GP-44: which source, and is it offered for Partly approved? | Copy the source. Offer it for both | |
| B30 | The Partly approved details page is not drawn | Join 44a and 43: both boxes, Enter order, and Patient told as a step | |
| B31 | "Prescription in RXWeb" is a progress step on 40 and 42, but not on 44a, and no column stores it | Text only, never marked done by itself | |
| B32 | 30, 31 and 32 are drawn inside the patient record, also when staff start from the GP requests list | Always go to the patient's GP requests tab after sending or saving, as drawn | |
| B33 | "GP" filter: surgery or doctor? | Same choice as patients C2 | |
| B34 | GPR-10000 sorts before GPR-1001 as text | Same solution as patients C1 | |
| B35 | Only the decision example shows `version` | Send and check it on every change: PATCH, send, mark-sent, decision and patient-told | |
| B36 | Send to GP with unsaved changes on the form | Save with PATCH first, then send with the new version | |

## C. Questions for the client (SRS section 9.2)

Use the current answer until the client replies. The numbers follow the SRS.

| # | Question | Use for now | Decision |
| --- | --- | --- | --- |
| C1 | How do website and BeWell orders get into Medspoint? | Staff type them in. The tables also allow automatic arrival. Do not build an import | |
| C2 | Does BeWell send the order straight to the GP? A second request would be a duplicate | Staff check before sending | |
| C3 | How does the GP approve: by email, or through RXWeb? | Staff record the decision, wherever the answer appears | |
| C4 | When are end dates different often enough for a flag? | More than 7 days apart in each of the last 2 supplies | |
| C5 | Are the 3 ways an order comes right? | As drawn | |
| C6 | Do local surgeries accept requests from a pharmacy, and how? | Offer both methods. Needs a data protection expert | |
| C7 | Which nhs.net account sends the emails? | One account for the pharmacy. Normally needs an application account, requested by its nhs.net administrator. Needs a data protection expert | |
| C8 | Does the GP need the date of birth? | Name and NHS number only. Needs a data protection expert | |
| C9 | What happens to a Pending request that is no longer needed? | It stays Pending. There is no cancel | |
| C10 | What if the GP answers for some medicines only? | Staff save when all answers are in | |
| C11 | What can a dispatcher do here? | Same as Pharmacy staff, with a masked NHS number | |
| C12 | Has the client signed off the V2 wireframes? | Build as drawn | |

## Already answered on 30 December 2026

Do not ask these again.

- No follow-up with the GP. It is not the pharmacy's responsibility.
- Separate requests by reorder window, typically 7 to 10 days before the due date.
- One request for medicines due within the same 7 days.
- Flag the pharmacy team to ask for a one-off short supply when end dates keep differing.
- Ways to order: GP surgery or clinic in person, pharmacy staff, BeWell and the website.
