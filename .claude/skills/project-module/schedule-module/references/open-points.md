# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | Which module owns the assignment? Riders, lists, requests and schedule all show it | Nothing is built | This one. The others read it through `AssignmentLookup` | 1 Jan 2027: built as suggested, not asked |
| A2 | "Rider cancelled" is drawn as a status, but `DeliveryStatus` and the tabs of 76 do not have it | `open_order_id` in the database has a fixed list of open statuses | Do not add a status. The request is Scheduled, and the badge is worked out | 1 Jan 2027: built as suggested, not asked |
| A3 | Cancelling needs the rider app, which has no endpoints yet | Only the user type and Sanctum exist | Leave 103 to 105 out until the app is built. Or build and test the service method now, without an endpoint. **Ask the user** | 1 Jan 2027: `ScheduleService::cancelByRider()` is built and tested, without an endpoint |

## B. Gaps and contradictions

Settle B1 to B3 before the migration.

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | Is availability one switch or a choice for each day? | See `riders-module` B1. This page shows it beside a date, so a single switch looks as if it were for that day. Use the heading "Available now" if it is a switch. **Ask the user** | 1 Jan 2027: built as suggested, not asked. One switch, heading "Available now" |
| B2 | 97 has "Change date" for a delivery with a rider. F7 and DEL-46 allow changes only **before** a rider is assigned | Follow 97, but only for the date. The rider, who may not work that day, and the slot are removed, and staff assign again. **Ask the user** | 1 Jan 2027: built as suggested, not asked. Still ask |
| B3 | 98 lets staff change the date. What happens to a delivery that is in a list of another date? | If all deliveries of the list are chosen, the list moves to the new date. Otherwise the chosen ones leave it. Simpler: make the date read-only here, and use only Change date. **Ask the user** | 1 Jan 2027: built the simpler way, not asked: the date is read-only on the assign form. Still ask |
| B4 | On 76a, deliveries of different dates can be chosen together | The form starts with an empty date, and says that all get the chosen one. Same-day ones cannot be joined with another date | 1 Jan 2027: follows from B3. Deliveries with different dates cannot be assigned together |
| B5 | Can staff cancel a request that has a rider? DEL-25 allows it only while Scheduled | Keep DEL-25. Staff cannot take a rider off a delivery without giving it to another. If they need to, add "Remove rider" with a reason | 1 Jan 2027: built as suggested, not asked |
| B6 | A rider cancels a delivery of tomorrow. Staff look at today and see nothing | Show a line on every day: "1 delivery on 23/12/2026 was cancelled by a rider", with a link. Settle it fully with Notifications | 1 Jan 2027: the box is shown on every day, with the delivery date |
| B7 | Slots: 98 says "There are no fixed slots", but the fields are lists to choose from | Every 30 minutes from 08:00 to 20:00 | 1 Jan 2027: built as suggested, not asked |
| B8 | A rider has two slots that overlap, or 30 deliveries in one hour | No limit. Staff see the numbers | 1 Jan 2027: built as suggested, not asked |
| B9 | On 98, only the availability counts. A rider with a locked PIN can be chosen and then cannot open the app | Allow it, with "PIN locked" beside the name (`riders-module` B7) | 1 Jan 2027: built as suggested, not asked |
| B10 | The delivery date has passed and the request is still open. It is on no future day | It stays on its day. The Delivery requests page finds it with "Date passed". Show a line on today's page too: "2 deliveries from earlier days are still open" | 1 Jan 2027: it stays on its day. The line on today's page is not built |
| B11 | A rider's reason and a staff reason: free text or a list? "Vehicle problem" and "Rider is not available" look like choices | Free text. A list would make reports easier | 1 Jan 2027: built as suggested, not asked |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | What are the working hours of riders, and are there deliveries at weekends and on bank holidays? 28/12/2026 on the wireframes is a bank holiday in England | Every day, 08:00 to 20:00 | 1 Jan 2027: built with the current answer. Still ask the client |
| C2 | Do patients get the time slot, or only the date? 95 says only the date | Nothing is sent yet | |
| C3 | May the rider see the contact number of the patient? `delivery-requests-module` C3 | No | |
| C4 | How long are assignments kept? They say who carried a patient's medicine | Kept | |
| C5 | Until when before the slot can a rider cancel? | Until pickup | |
