# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | A domain of its own, or part of Deliveries? | `delivery-requests-module` A2 says that later delivery modules get their own domains | Domain `DeliveryLists`, table `delivery_lists` | 1 Jan 2027: built as suggested, not asked |
| A2 | `Deliveries` must take a request out of its list when it is cancelled or changed | `DeliveryService::cancel()` and `edit()` know nothing about lists | The column is on `delivery_requests`, so `DeliveryService` clears it without using this module | 1 Jan 2027: built as suggested, not asked |

## B. Gaps and contradictions

Settle B1 and B2 before the migration.

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | On 92 staff choose a date. Does it filter the requests, or give the chosen requests a new date? | It filters. The patient was told the date of the request, so making a list must not move it. **Ask the user** | 1 Jan 2027: built as suggested, not asked. The date filters. Still ask |
| B2 | 85 shows DR-3101 and DR-3110 in DL-101, on 22/12. 103 and 106 show the same two requests on the same day with "—" as their list | The list is optional, and "—" is an example without a list. Treat the difference as a mistake in the drawing. **Tell the client** | Tell the client |
| B3 | Schedule can assign one delivery of a list. The list then has some with a rider and some without. Which status, and which buttons? | Scheduled, because it still needs a rider. "Assign rider" takes only the rest | 1 Jan 2027: built as suggested, not asked |
| B4 | A rider cancels a delivery that is in a list. Does it stay in the list? 103 shows "—", F9 names the case as part of this flow | It stays, and the list needs a rider again | 1 Jan 2027: built as suggested, not asked |
| B5 | A list where everything is finished but one delivery failed is "Delivered"? No other status is drawn | Delivered, with "1 failed" beside it. Otherwise a list with a failure stays open for ever | 1 Jan 2027: built as suggested, not asked |
| B6 | A failed delivery gets a new request later. Is that one in the old list? | No. The new request starts without a list | 1 Jan 2027: built as suggested, not asked **Changed on 1 Jan 2027:** the same request is rescheduled, and it leaves its list. |
| B7 | Can the type or date of a list be changed? There is no Edit | No. Remove the deliveries, or assign them with another date on 98, which takes them out of the list (`schedule-module` B3) | 1 Jan 2027: no. Remove the delivery, or change its date |
| B8 | Can a wrong list be removed? There is no button | No button. It closes when its last request is cancelled or moved. If staff ask for it, add "Close list", which frees all its deliveries while none has a rider | 1 Jan 2027: built as suggested, not asked |
| B9 | The Rider filter: active riders only? | Also inactive ones who are in a list, so that old lists can be found | 1 Jan 2027: every rider who is in a list now |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Which number comes first? The wireframes use DL-099 to DL-106, with three digits. The other modules start at 1001 | DL-101 | 1 Jan 2027: built with the current answer. Still ask the client |
| C2 | Do riders need the list on paper? It would hold names and addresses, and could be lost | No printing | 1 Jan 2027: not built. Still ask the client |
| C3 | How many deliveries can a list have? | 50 | 1 Jan 2027: built with the current answer. Still ask the client |
| C4 | Does the order of the deliveries matter, such as a route? | No. They are shown in the order of their request IDs | 1 Jan 2027: built with the current answer. Still ask the client |
