# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | When to build it | Nothing can be delivered, failed or returned yet | After Failed deliveries and Returns. Every one of the six examples on 123 has such a status. **Ask the user** | |
| A2 | Who owns the photo? | No table, no upload, no disk for it | The rider app. This module only shows it, and sets the rules for it | |
| A3 | Some lines need more than the events have | `created`, `rider_assigned` and the others up to pickup are saved since 1 January 2027 with person, time and assignment | Nothing for these. The new modules save `failure_id` and `return_id` in their events | |

## B. Gaps and contradictions

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | "Every delivery" (F13), but 123 shows only finished and failed ones. The Delivery requests page lists them all too | Every request, as written. The filter "Last 30 days" leaves out those of a later day. **Ask the user** if open and cancelled ones should be here | |
| B2 | "Date: Last 30 days", but 123 also shows 20/11 and 21/10, while the day is 22/12 | A mistake in the drawing. The filter works on the delivery date | |
| B3 | Which rider does the filter mean, when two riders had the delivery? | Anyone who made an attempt. The column shows the last one | |
| B4 | 125 has the line Scheduled, 126 does not | Show it always. Every request has the event | |
| B5 | 126 has no "Rider assigned" after "Rescheduled" | As drawn. Add the new rider to the line Rescheduled when it is another one | |
| B6 | The order of 123 is not by time: 09:55, 09:20, 10:20 on one day | By delivery date, then the last update, newest first | |
| B7 | 123 says "Returned", the built label is "Returned to pharmacy" | The built label | |
| B8 | 126 was a same-day delivery that arrived a day later | Keep the type. See B7 of `failed-deliveries-module` | |
| B9 | 125 has the medicine beside the photo and the times. Is it needed to answer "when and how"? | As drawn, with `orders.view`. Ask the client if it can be left out | |
| B10 | Two requests for one order, as on screen 16. Does one page show both? | No. One page for each DR number. With `failed-deliveries-module` B1 this happens only after a cancelled request | |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | How long are photos and the history kept? A photo can show a home, a face or the label with name and medicine. Ask who is responsible for data protection | Do not save photos before this is answered | |
| C2 | What must be on the photo, and what must not? For example no people, and the label turned away | Tell it to riders in the app | |
| C3 | Must Medspoint record who looked at a photo? | No. Access is limited by permission only | |
| C4 | Do patients sign, or is the photo enough? **Ask a pharmacist** about controlled drugs | Photo only, as drawn | |
