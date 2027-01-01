---
name: delivery-lists-module
description: Requirements and build guide for the MedsPoint delivery lists module (Riders, delivery lists and schedule wireframes, F9 and screens 91 to 96 and 102). Use whenever work touches delivery lists, the Delivery lists page, Create delivery list, list IDs such as DL-104, grouping ready delivery requests by type and date, adding deliveries to a list or removing them, or the status or riders of a list, in backend/ or frontend/, and when another module (schedule, delivery requests, riders, packages) shows, needs or changes the list of a delivery.
---

# Delivery lists module

A delivery list groups delivery requests of one type and one date, so that staff can give them to a rider together.

**In scope:** the Delivery lists page with tabs, search and filters, create a list, its page, and adding and removing deliveries.

**Out of scope:** choosing the rider and time slot, and reassigning (`schedule-module`, screens 98 to 102), riders (`riders-module`), creating requests (`delivery-requests-module`), the order of the stops or a route, and the rider app.

## Sources

"Medspoint - Riders, delivery lists and schedule wireframes.pdf", received on 1 January 2027: F9, screens 91 to 96, and 102, which shows a list after a reassignment.

There is no SRS. The LIST IDs, tables and endpoints were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): LIST-01 to LIST-31, permissions, how the status is worked out, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): table, endpoints, each step in order, changes in other modules
- [references/screens.md](references/screens.md): screens F9, 91 to 96 and 102, and cases that are not drawn
- [references/open-points.md](references/open-points.md): gaps and contradictions, questions for the user and client

## Workflow

1. **Find the LIST IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/DeliveryLists/` and `frontend/src/modules/delivery-lists/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `DeliveryLists` to `DomainServiceProvider`.
5. **Test** each LIST ID in `backend/tests/Feature/DeliveryLists/`, using the acceptance tests in requirements.md. Run the full suite, because Deliveries changes too.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/delivery_lists.php`.

## Rules that are easy to break

**What a list holds**
- Every delivery in a list has the type and the date of the list. The server checks each one when the list is saved. The form showing only matching ones is not a check.
- A request is in one list at most. `delivery_requests.delivery_list_id` can hold only one, so do not build a table between the two.
- Only a Scheduled request with a package, without a rider and without a list, can be added.
- Check every ID that was sent. If one of them cannot be added, save nothing, and name the requests that cannot.
- Lock the list, then the requests in the order of their IDs. Two staff can choose the same request at the same moment.

**When a request changes**
- A request that is cancelled, or gets another date or type, must leave its list. That happens in `DeliveryService`, in the same transaction. It clears the column itself, because Deliveries must not use this module.
- A request without a list is normal. Screens 103 and 106 show "—". Never require a list for assigning.

**Status and rider**
- A list has no status column and no rider column. Both are worked out from its deliveries, so the two can never disagree. After a reassignment, one list has two riders (102).
- Work out the status in one place, in SQL for the filter and in PHP for the page, and test that both agree.

**Dates**
- "Today" is the UK date: `UkDate::today()`. For a same-day list, the server sets the date. Do not trust a date from the client.

**Privacy**
- Riders get 401 or 403 on every endpoint here.
- The pages show names and addresses, and never medicines or an NHS number.
- Search is a POST, so that names stay out of web addresses. Keep names and addresses out of logs and event `details`.

**List page**
- `DL-1000` sorts before `DL-101` as text. Order by the number.
- Load the counts, riders and statuses for the whole page together, not once per row.

**Messages**
- Screen 95 says that the rider gets a notification and patients get a message. Nothing is sent until Notifications is built, so do not show that text.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Delivery requests, Packages | built | everything | |
| Riders (`riders-module`) | not built | the Rider column and filter | Every list shows "Not assigned" |
| Schedule (`schedule-module`) | not built | Assign rider, Reassign, the time slot, screens 95 and 102 | Every list stays Scheduled. Leave out the buttons |
| Rider app | not built | Out for delivery, Delivered | The rules for these statuses can be built and tested |
| Notifications | not built | messages to riders and patients | Leave out |

**State:** nothing is built yet. Create, add, remove and the page can be built before Schedule. Build Riders first.

List what is left out in the summary, with its LIST IDs.

## Using delivery lists from another module

- Schedule shows the list ID of each delivery. It reads the codes through `DeliveryListLookup`, a small class that uses no other module.
- "Assign rider" on a list opens the form of Schedule with the deliveries of the list that have no rider yet. Schedule assigns deliveries, not lists.
- This module uses `DeliveryService` to put a request in a list, and `AssignmentLookup` of Schedule for the riders and the time slot.
