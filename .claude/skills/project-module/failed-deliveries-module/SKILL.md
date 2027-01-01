---
name: failed-deliveries-module
description: Requirements and build guide for the MedsPoint failed deliveries module (Failed deliveries, returns and delivery history wireframes, F11 and screens 107 to 116). Use whenever work touches the Failed deliveries page, recording a failed delivery, failure reasons such as No one home or Address not found, rider comments on an attempt, rescheduling a delivery after it failed, the Needs review, Rescheduled or Returning badges, or the Failed status of a delivery or order, in backend/ or frontend/, and when another module (rider app, schedule, returns, delivery history, orders, reminders) records, reads or reacts to a failed attempt.
---

# Failed deliveries module

A rider could not hand over a package. Staff read why, and then decide: deliver it again on a new date, or bring the package back.

**In scope:** the Failed deliveries page with tabs, search and filters, the page of one failed attempt, Record failed delivery by staff, Reschedule, and the button that starts a return.

**Out of scope:** following the package back and confirming it (`returns-module`), the full status history (`delivery-history-module`), moving a delivery before pickup (`schedule-module`), the rider app, and messages.

## Sources

"Medspoint - Failed deliveries, returns and delivery history wireframes.pdf", received on 1 January 2027: F11 and screens 107 to 116.

There is no SRS. The FAIL IDs, tables and endpoints were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): FAIL-01 to FAIL-41, permissions, form fields, badges, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): table, endpoints, each step in order, changes in other modules
- [references/screens.md](references/screens.md): screens F11 and 107 to 116, and cases that are not drawn
- [references/open-points.md](references/open-points.md): gaps and contradictions, questions for the user and client

## Workflow

1. **Find the FAIL IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/FailedDeliveries/` and `frontend/src/modules/failed-deliveries/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `FailedDeliveries` to `DomainServiceProvider`. Build the table of `returns-module` first, or together: the badges need it.
5. **Test** each FAIL ID in `backend/tests/Feature/FailedDeliveries/`, using the acceptance tests in requirements.md. Run the full suite, because Deliveries, Orders, Schedule and Riders change too.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/failed_deliveries.php`.

## Rules that are easy to break

**One request, several attempts**
- Rescheduling keeps the same delivery request and the same DR number (110, 112, 126). It does not create a new one. This changes point B5 of `delivery-requests-module`.
- Each failed attempt is its own row in `delivery_failures`, and is never changed into the next one. Save the delivery date, time slot and assignment of the attempt there: rescheduling overwrites the date and slot on the request.
- While a failed order has a request that can be rescheduled, staff must not create a second request for it. `OrderStatus::isReadyForDelivery()` allowed that for `failed`. This is closed since 1 January 2027: keep it so, or one package gets two deliveries.

**Statuses**
- "Needs review", "Rescheduled" and "Returning" are not statuses of the request. They are worked out from the attempt and its return, in one place, in SQL for the tabs and in PHP for the page. Test that both agree.
- The request is Failed until it is rescheduled or the return is confirmed. Do not add a `returning` status: `DeliveryStatus::isOpen()` and the column `open_order_id` would have to change.
- The request and the order move together, in one transaction, through `DeliveryService` and a service of Orders. No endpoint accepts a status.

**Recording by staff**
- Only for a request that is Out for delivery. The server works out the rider from the current assignment. Never accept a rider from the form: a wrong one would blame another person.
- The attempt time is a UK time, not in the future and not before the rider left.
- The rider may record it in the app at the same moment. One attempt is saved, and the other person gets a 409. The unique index on the assignment decides.

**Rescheduling**
- Lock the rider, then the order, then the request. Then check everything again. All or nothing.
- The server checks that the rider is active and available, as in Schedule. Use `RiderLookup::lockAssignable()`, and do not write a second check.
- End the old assignment and start a new one, also when the same rider is chosen again. Assignments are never changed.
- A same-day delivery may get a later date here (DR-2871). It keeps its type. Everywhere else the rule "same day is today" stays.
- The package may still be with the first rider. Say so on the form (open point B2).
- It leaves its delivery list, because its date changes.

**Riders**
- After a failure, the rider still has the package. Such a rider must not become inactive until the package is back or handed over. `AssignmentLookup::openCount()` counts only open requests, so `RiderService` also asks `packagesNotBack()`.
- Do not end the assignment when the delivery fails. Schedule counts it for that day (SCH-04), and it says who has the package.

**Medicines**
- The patient does not have the medicine. Stock does not change, and reminders must not count this supply. `OrderRepository` already leaves out failed orders.

**Privacy**
- Riders get 401 or 403 on every endpoint here. The app gets its own.
- No medicines and no NHS number on these pages.
- Comments are free text about somebody's home. Refuse an NHS number in them, and keep them out of logs and event `details`. Vue escapes them: never use `v-html`.
- Search is a POST, so that names stay out of web addresses.

**Messages**
- 110 and 112 say that the rider gets a notification and the patient gets the new date. Nothing is sent until Notifications is built, so do not show that text. Tell the user that staff must call them until then.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Delivery requests, Packages, Riders, Schedule | built | everything | |
| Something that sets Out for delivery | **not built** | recording a failure, and so everything after it | The pages work and stay empty. On 1 January 2027 the user chose that staff do not set this by hand (`delivery-requests-module` B6). See open point A1 |
| Returns (`returns-module`) | built | Return to pharmacy, the Returning tab | Build them together |
| Rider app | not built | riders record the failure | Service method, tested, without an endpoint |
| Notifications | not built | messages to riders and patients | Leave out |

**State:** built on 1 January 2027, FAIL-01 to FAIL-40, backend and website. FAIL-41 waits for Notifications. The reason on the order page (OR-47) is not built. Where it is:

- `backend/app/Domains/FailedDeliveries/`: `FailedDeliveryService`, and `FailureStatus` for the badges
- `DeliveryService` and `DeliveryProgressService` (Orders) for the statuses, `ScheduleService::startAgain()` for the rider
- `frontend/src/modules/failed-deliveries/`, with `FilteredList.vue` and `RiderTable.vue`, which other pages share
- Endpoints: `docs/modules/FailedDeliveries.md`

List what is left out in the summary, with its FAIL IDs.

## Using failed deliveries from another module

- The rider app records a failure with the same service method as staff. The rider comes from the token, and the delivery must be that rider's own.
- Returns reads the attempt through the model `DeliveryFailure`. It must not use a service of this module, because this module uses `ReturnService`.
- "Reschedule delivery" on a returned package (122) opens the form of this module.
