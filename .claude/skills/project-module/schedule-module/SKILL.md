---
name: schedule-module
description: Requirements and build guide for the MedsPoint schedule module (Riders, delivery lists and schedule wireframes, F10 and screens 97 to 106). Use whenever work touches the Schedule page, planning deliveries for a day, assigning a rider to one or several deliveries or to a list, time slots, reassigning a delivery with a reason, changing the date of an assigned delivery, a rider cancelling before pickup, how many deliveries a rider has, or the Rider assigned status, in backend/ or frontend/, and when another module (riders, delivery lists, delivery requests, rider app) needs to know which rider has a delivery.
---

# Schedule module

The Schedule shows one day: which riders are available, how much they have, and every delivery. Here staff give deliveries to a rider with a time slot, and move them to another rider.

**In scope:** the Schedule page, assigning one or several deliveries, reassigning one, changing the date, and what happens when a rider cancels before pickup.

**Out of scope:** riders themselves (`riders-module`), making lists (`delivery-lists-module`), creating and editing requests (`delivery-requests-module`), the rider app, pickup and delivery, proof, failed deliveries, and messages.

This is the only module that decides who has a delivery. The assign form is also opened from Delivery lists (94) and Delivery requests (76a and 79).

## Sources

"Medspoint - Riders, delivery lists and schedule wireframes.pdf", received on 1 January 2027: F10 and screens 97 to 106. Screen 80 (change the date) is in `delivery-requests-module`.

There is no SRS. The SCH IDs, tables, endpoints and the new permission code were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): SCH-01 to SCH-43, permissions, form fields, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, endpoints, each step in order, changes in other modules
- [references/screens.md](references/screens.md): screens F10 and 97 to 106, and cases that are not drawn
- [references/open-points.md](references/open-points.md): gaps and contradictions, questions for the user and client

## Workflow

1. **Find the SCH IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Schedule/` and `frontend/src/modules/schedule/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `Schedule` to `DomainServiceProvider`.
5. **Test** each SCH ID in `backend/tests/Feature/Schedule/`, using the acceptance tests in requirements.md. Run the full suite, because Deliveries and Riders change too.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/schedule.php`.

## Rules that are easy to break

**Assigning**
- All or nothing. If one of the chosen deliveries cannot be assigned, none is, and the message names it.
- Lock the rider first, then the requests in the order of their IDs, and check everything again after the locks. Marking a rider inactive locks the same row, so a delivery can never go to a rider who has just become inactive.
- The server checks that the rider is active **and** available. A grey row on the form is not a check.
- Only a Scheduled request can be assigned. Only a Rider assigned one can be reassigned. Once it is out for delivery, staff cannot move it: the package is with the rider.
- Send the version of each request, so that staff do not assign something that a colleague has just changed.
- The order does not change. It stays Packed until the rider leaves with it.

**Who has a delivery**
- The rider is in `delivery_assignments` and nowhere else. Do not add a rider column to `delivery_requests` or `delivery_lists`: two places can disagree.
- An assignment is ended, never changed or deleted. It must stay possible to see who had a patient's medicine, and when.
- One request has one current assignment at most. A unique index decides this.

**A rider who goes off**
- Deliveries that are already assigned stay with a rider who becomes unavailable (F10). Do not move or end them automatically.

**A rider cancels**
- Only before pickup, only the rider who has it, and only from the rider app. The rider comes from the token and the delivery is looked up among that rider's own. There is no staff endpoint that acts for a rider.
- The request goes back to Scheduled. "Rider cancelled" is a badge that is worked out, not a status: a new status would change `DeliveryStatus::isOpen()` and the generated column `open_order_id`.
- After cancelling, the rider must not see the delivery any more, also not through an old link.

**Dates and slots**
- "Today" is the UK date. Slots are UK clock times, saved as times without a date or zone. Do not turn them into UTC: 09:00 would become 08:00 in summer.
- A same-day delivery is always today. Its date cannot be changed here either.
- The assigned date and time on the form is only shown. The server sets the real one.

**Privacy**
- Riders get 401 or 403 on every endpoint here.
- No medicines and no NHS number on these pages. What the rider gets later is fixed in `patients-module` and `delivery-requests-module`: name, address, neighbour and note.
- The reason is free text about a person. Refuse an NHS number in it, and keep it out of logs and event `details`.

**Messages**
- The wireframes say "gets a notification" many times. Nothing is sent until Notifications is built. Do not show these texts before that: staff would believe that the rider knows.

**The page**
- Load the riders with their counts, and the deliveries with patient, list and rider, each in a fixed number of queries.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Delivery requests, with the status `rider_assigned` | built | everything | |
| Riders (`riders-module`) | not built | everything | Build it first |
| Delivery lists (`delivery-lists-module`) | not built | the Delivery list column, 95 and 102 | Show "—" and go back to the Schedule |
| Rider app | not built | availability, cancelling (103 to 105), Out for delivery | All riders are available. Build and test the service method for cancelling, without an endpoint, only if the user wants it now |
| Notifications | not built | messages to riders and patients | Leave out |

**State:** nothing is built yet. Build Riders, then Delivery lists, then this module. It also finishes DEL-49 (one rider for several requests) and the rider's name on the patient record (DEL-29 and 30).

List what is left out in the summary, with its SCH IDs.

## Using the schedule from another module

- Riders, Delivery lists and Deliveries read who has a delivery through `AssignmentLookup`, a small class that uses no other module.
- This module moves a request only through `DeliveryService`, which checks the status before and writes the event.
- The rider app will call this module to cancel, and `DeliveryService` for pickup, delivery and failure.
