# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027; check them again before relying on them.

## A. The SRS and the code disagree, or the code is missing

Decisions shared with the other module skills are recorded in their open-points.md. Check there first.

| # | Topic | SRS | Code | Recommendation | Decision |
| --- | --- | --- | --- | --- | --- |
| A1 | JSON names, error codes | camelCase | snake_case, `ApiResponse`, upper-case codes | As in the other modules, decided on 31 Dec 2026 | 1 Jan 2027: as suggested |
| A2 | Database | PostgreSQL | MySQL, with SQLite in tests | MySQL, portable column types, check constraints only on MySQL | 1 Jan 2027: as suggested |
| A3 | `end_date` worked out by the database | Generated column | `order_items.ends_on` is worked out in PHP by `SupplyDates`. MySQL and SQLite write date sums differently | Same as orders: a normal column, set by the service | 1 Jan 2027: as suggested |
| A4 | Delivery date | REM-05 needs it | Nothing sets Delivered, and orders have no delivery date. `packed` is the last status | Until Deliveries exists, offer "Delivery date" as disabled, with the reason. Ask the user | 1 Jan 2027: as suggested. Shown as disabled, and the API refuses `delivery`. REM-05 is not built. Deliveries switches it on in `CountFrom::available()` |
| A5 | Email | Delivery reports from a supplier | SMTP or log mailer, no supplier, `MAIL_MAILER=log` | Its own mailer setting for reminders. Refuse `log`. Without reports, "Delivered" and bounces that come later are not seen: tell the user about this gap | 1 Jan 2027: as suggested, in `ReminderMailer`. Without a mail account the messages wait and the Reminders page says so |
| A6 | Reorder window of GP requests | The patient's first reminder date | A fixed 10 in `config/gp_requests.php`, used by `EndDateGroups::window()` | Use the reminder that covers the medicine, otherwise the settings with the short supply rule. A 10-day supply then opens on day 6, not day 1 | 1 Jan 2027: as suggested, in `ReorderWindow`. `grouping.reminder_days_before` is removed |
| A7 | Scheduled jobs | Every 5 minutes | No scheduled task yet | Add one in `routes/console.php`, and the cron entry in "Going live" | 1 Jan 2027: as suggested: `medspoint:send-reminders` every 5 minutes |

## B. Gaps and contradictions in the SRS and wireframes

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | REM-01 plans a reminder for every Repeat order, but the order form has a "Set the next reminder" box that staff can untick | The box decides, and only for a Repeat order. It is saved in `orders.set_reminder` | 1 Jan 2027: as suggested |
| B2 | "Repeat patient" or "Repeat order"? An order keeps its own type (orders B11). On a new prescription, the box says "Tick this if the GP made it a repeat", so a One-off order can have it ticked | The type of the order counts. Ask staff to choose Repeat when they tick the box on a One-off order | 1 Jan 2027: as suggested. The server refuses a ticked One-off order with a message to choose Repeat |
| B3 | A patient with two orders that end in the same week. Section 3.2 groups medicines, but a reminder has one `order_id` | One reminder for each order, as the table is drawn. The patient can then get two emails on one day: tell the user | 1 Jan 2027: as suggested |
| B4 | What counts as an open GP request in REM-18? | A request for the medicine that is Pending, Sent or Email failed, or approved for this medicine without an order. Never the request of the reminder's own order, and never a rejected medicine | 1 Jan 2027: as suggested. An approved request without an order counts only if it was made at or after the reminder's own order |
| B5 | A Pending GP request cannot be cancelled (GP requests C9). A forgotten one would stop every later reminder for that medicine without anybody noticing | Show it on the closed reminder, with a link. Ask the client for a way to cancel a request | 1 Jan 2027: the closed reminder links to the GP request (`ordered_gp_request_id`). Cancelling a request still waits for the client |
| B6 | Only some of the medicines are already ordered. The end date in the email is the earliest one, which may belong to an ordered medicine | Use the earliest end date of the medicines that are left, in the text only. Keep the planned dates. Confirm the reminder only when all its medicines are ordered | 1 Jan 2027: as suggested |
| B7 | REM-18 checks only just before sending, but REM-45 and 50 say "as soon as" | Check when an order or GP request is saved too. Before the first message: closed as already ordered. After it: confirmed | 1 Jan 2027: as suggested |
| B8 | "Days left" is counted in two ways. On 55, 21/01 to 30/01 is "10 days left". On 47, on 22/12 a medicine that ends on 24/12 has "2 days" | Count as drawn on each screen, and ask. By the rule of section 3, 47 should show 3 days | 1 Jan 2027: as suggested |
| B9 | REM-09: several send dates have passed, or the medicine has already ended | One message at the next send time, and the other passed ones become `stopped`. If a later message is due on that same day, send only one. If the medicine has ended, send nothing and ask staff to call | 1 Jan 2027: as suggested. On an order, a supply that ends before a message could go gets no reminder. The form refuses it with `MEDICINE_ENDED`. If the medicine ends while a message waits, the reminder is Failed with `medicine_ended`, in No reply |
| B10 | REM-49 plans reminders for the current supplies when the settings are completed. With REM-09, every patient whose send date has passed gets an email at the next send time | Only supplies that end today or later, with no newer order. Show staff how many patients will get an email, and ask them to confirm. Run it as a job | 1 Jan 2027: as suggested, with the numbers in a dialog, and a queued job after saving |
| B11 | REM-24 allows late messages only from 08:00 to 20:00, but staff can set any normal time, such as 03:00 | Accept only 08:00 to 20:00 in the settings and on the form. This also avoids the hour that is skipped or repeated when the clocks change | 1 Jan 2027: as suggested |
| B12 | A dispatcher can add a reminder but not open the settings, which fill the form | Return the starting values from their own endpoint with `reminders.edit`. Show the "complete the settings" message to all, and the button only with `reminders.settings` | 1 Jan 2027: as suggested |
| B13 | The staff call days are required on Add reminder, but 57 has no field | Add it below the reminders, filled from the settings | 1 Jan 2027: as suggested |
| B14 | "Confirmed on" and "Reply by" for a patient who simply ordered. `replied_at` is only for recorded replies | Add `confirmed_at`. Show "Patient ordered" under Reply by | 1 Jan 2027: as suggested |
| B15 | REM-16 needs a history of the settings, but there is no table. `reminder_events` needs a reminder | Add `reminder_setting_changes` | 1 Jan 2027: as suggested |
| B16 | The last message failed. "The waiting time after the last message" never starts, so it stays Failed | Keep it in Today until staff act. Show Failed above Sent | 1 Jan 2027: as suggested |
| B17 | In which tab is each reminder? Only examples are drawn | Today: a send date of today (any status but Closed), plus Sent and Failed from earlier days. Upcoming: Scheduled for a later day, then Starts after delivery. No reply: No reply, and Failed without an address. Confirmed: Confirmed | 1 Jan 2027: as suggested |
| B18 | Confirmed has no end, so it grows for ever | As in orders and GP requests: always show those without a GP request, and the rest for 30 days | 1 Jan 2027: as suggested |
| B19 | Send again on a reminder that did arrive (53). Does it count as the last message, and which text goes? | Yes: the staff call days start again. Send the later text if an earlier message was sent, otherwise the first one | 1 Jan 2027: as suggested. The ways to order come from the current settings when a message is sent |
| B20 | Can staff record a reply before any message went? The patient may call early | No. Staff create the GP request, and the reminder closes as already ordered | 1 Jan 2027: as suggested |
| B21 | A reply saved by mistake cannot be corrected | Not in the SRS. Ask the client. Until then, staff add a new reminder, or create the GP request by hand | 1 Jan 2027: as suggested |
| B22 | REM-10: does a closed reminder count as "already has a reminder"? | No, or staff could never plan a removed one again | 1 Jan 2027: as suggested |
| B23 | Staff correct the start date or days of supply on Add reminder. Does the order change? | No, only the reminder. GP requests still reads the order, so the dates can differ. Point staff to Edit order while the order can be edited | 1 Jan 2027: as suggested |
| B24 | On the form, medicines with 30 and 7 days of supply share one list. Is "10 days before" an error for the second group? | An error only if it fits none of the groups. Otherwise leave it out for that group, and show it in the preview | 1 Jan 2027: as suggested. The short supply rule works for each group |
| B25 | `order_id` can be empty for a reminder without an order, but the form fills medicines only from the latest order | Use the latest order of each medicine, so that no medicine is missed. With no order, say that one is needed. Keep the column nullable | 1 Jan 2027: as suggested |
| B26 | The order is edited after the reminder is planned, and staff changed the reminder by hand | Work out the dates again and keep the staff's list. Medicines that were removed from the order leave the reminder. Close it when none is left. Orders can be edited only until dispensing starts | 1 Jan 2027: as suggested |
| B27 | The patient changes to eRD or One-off while a reminder is open. PAT-51 says that a new type applies to later reminders only | Follow PAT-51, but ask for eRD, because those patients get no reminder | 1 Jan 2027: as suggested |
| B28 | The delivery failed, so the patient does not have the medicine | Decide with Deliveries. `lastEndDates()` already ignores failed orders | 1 Jan 2027: open, decide with Deliveries |
| B29 | REM-26: a patient who wants no reminders "gets none", but "staff see this on the reminder" | Plan the reminder, send nothing, and show it in No reply on its first send date, with the label "No reminders". Add the choice to Edit patient | 1 Jan 2027: as suggested. `failure_reason` is `no_reminders` |
| B30 | No email subject is given | "Your medicine from Medspoint Pharmacy". Ask with C9 | 1 Jan 2027: as suggested, until C9 |
| B31 | May staff write "Medspoint Pharmacy" and medspoint.co.uk in the code? | No. `config/gp_requests.php` already has the pharmacy name. Share one setting | 1 Jan 2027: as suggested: `config/pharmacy.php` |
| B32 | Orders B5: does a late delivery move the dates? Orders B8: 7 days apart, one reminder or two? | B5: no, unless the reminder counts from delivery. B8: two, as in section 3.2. Then correct the OR-25 test in the `orders-module` skill, which expects one | 1 Jan 2027: as suggested |

## C. Questions for the client (SRS section 10.2)

Use the current answer until the client replies. The numbers follow the SRS.

| # | Question | Use for now | Decision |
| --- | --- | --- | --- |
| C1 | Do eRD patients get no reminder at all? | No message | 1 Jan 2027: built with the current answer. Still ask the client |
| C2 | Do reminders use the same 7 day groups as GP requests? | Yes, one reminder and one GP request for each group | 1 Jan 2027: built with the current answer. Still ask the client |
| C3 | If a send date has already passed, should the message go at once? | At the next send time, after a warning | 1 Jan 2027: built with the current answer. Still ask the client |
| C4 | Which address sends the messages, and who reads the replies? Needs a data protection expert | One monitored pharmacy address | 1 Jan 2027: built with the current answer. Still ask the client |
| C5 | Can a patient ask for no reminders? NHS England guidance says that patients can object. Needs a data protection expert | Yes, staff record it | 1 Jan 2027: built with the current answer. Still ask the client |
| C6 | Is the short supply rule right? | As in "Date rules" | 1 Jan 2027: built with the current answer. Still ask the client |
| C7 | Do later messages stop after a reply or an order, and do staff call after the last one? | Yes to both | 1 Jan 2027: built with the current answer. Still ask the client |
| C8 | Which date is selected first: medicine start or delivery? | Medicine start date | 1 Jan 2027: built with the current answer. Still ask the client |
| C9 | What is the final wording of the messages? | The drafts in requirements.md | 1 Jan 2027: built with the current answer. Still ask the client |
| C10 | Has the client signed off the V2 wireframes? | Build as drawn | 1 Jan 2027: built with the current answer. Still ask the client |

How website and BeWell orders reach Medspoint is open too: GP requests C1.

## Already answered on 30 December 2026

Do not ask these again.

- Email only for now.
- Staff set the time, and what happens without a reply, in the settings and on Add reminder.
- Several reminders for each supply can be set.
- The days of supply come from the GP: 10, 20 or 30 days, or 2 months.
- Medicines with different end dates are handled separately, unless they are due in the same week.
- No special next reminder when the medicine is not needed now.
- eRD patients do not confirm. They order from their own side.
- Ways to order: GP surgery or clinic in person, pharmacy staff, BeWell and the website.
