---
name: delivery-history-module
description: Requirements and build guide for the MedsPoint delivery history module (Failed deliveries, returns and delivery history wireframes, F13 and screens 123 to 126). Use whenever work touches the Delivery history page, the Status history or timeline of a delivery, finding an old delivery by rider, status, type or date, photo proof of a delivery, deliveries that failed first and were delivered later, or the events of a delivery request, in backend/ or frontend/, and when another module (delivery requests, schedule, failed deliveries, returns, rider app) adds a delivery status or event that must appear in the history.
---

# Delivery history module

Answers the question "when and how was this delivered?". It shows every delivery with its last status, and for one delivery every status, time, person and comment.

**In scope:** the Delivery history page with search and filters, the page of one delivery with its status history, and showing the photo proof.

**Out of scope:** changing anything. Each status is set by the module that owns it. Also out: taking and uploading the photo (rider app), reports and exports, and the activity log of staff.

## Sources

"Medspoint - Failed deliveries, returns and delivery history wireframes.pdf", received on 1 January 2027: F13 and screens 123 to 126.

There is no SRS. The HIS IDs and endpoints were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): HIS-01 to HIS-25, permissions, the lines of the status history, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): where each fact comes from, endpoints, photo rules, code to reuse
- [references/screens.md](references/screens.md): screens F13 and 123 to 126, and cases that are not drawn
- [references/open-points.md](references/open-points.md): gaps and contradictions, questions for the user and client

## Workflow

1. **Find the HIS IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/DeliveryHistory/` and `frontend/src/modules/delivery-history/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `DeliveryHistory` to `DomainServiceProvider`.
5. **Test** each HIS ID in `backend/tests/Feature/DeliveryHistory/`, using the acceptance tests in requirements.md.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/delivery_history.php`.

## Rules that are easy to break

**Read only**
- This module has no table of its own and changes nothing. Do not copy statuses into a history table: two places can disagree.
- It needs no method that saves. If a task here needs one, it belongs to another module.

**The status history**
- It is built in one place, on the server, from the events of the request, two events of the order, the assignments, the attempts and the returns. The website only shows the lines.
- Use the time and person saved with each event. Never work them out from the current state: after a reassignment or a reschedule, the current rider is not the one of the first attempt.
- Both attempts stay (126). Read the date, slot and rider of the first one from `delivery_failures`, because the request has only the newest.
- A new `DeliveryEventType` must either get a line here or be left out on purpose. Use a `match` without `default`, so that a forgotten one fails a test.
- Order by time, then by event ID. Several events can have the same second.

**The list**
- Delivered has two statuses, `delivered` and `delivered_to_neighbour`. The filter "Delivered" finds both.
- `DR-10000` sorts before `DR-1001` as text. Use the number.
- Load patients, orders and riders for the whole page together. `DeliveryRequest::ROW` has them.

**Privacy**
- This page collects the most about one person: name, medicine, when they are at home, a photo of their door. Return only what 125 shows. No address, no contact number, no NHS number.
- The medicine needs `orders.view`, as in `DeliveryFormResource`. Without it, leave the line out on the server, not in the website.
- Show the neighbour's door number, as drawn, and not the name.
- Search is a POST, so that names stay out of web addresses.
- Riders get 401 or 403 on every endpoint here.

**Photo proof**
- The photo is private. It is on a disk that the web server does not serve, and it is sent only by an endpoint that checks the session and the permission. No public link, and no signed link: anyone who gets such a link can open it.
- Never return the path or the original file name.
- Send `Cache-Control: private, no-store` and `X-Content-Type-Options: nosniff`. The pharmacy's computers are shared.
- The rules for uploading are in data-and-api.md. They bind the rider app.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Delivery requests, Schedule, Packages | built | the list and its filters, and the lines up to Rider assigned | |
| Failed deliveries, Returns | built | Failed, Rescheduled, Returned | |
| Rider app | not built | Out for delivery, Delivered, comments, photo | The lines are left out. Leave the Photo proof card out too |

**State:** built on 1 January 2027 without photos. HIS-16, HIS-18, HIS-22, the photo part of HIS-19 and the rider's comment on a delivered request (HIS-13) need the rider app. Where it is: `backend/app/Domains/DeliveryHistory/`, `frontend/src/modules/delivery-history/`, `docs/modules/DeliveryHistory.md`. The lines are made in `DeliveryTimeline`.

List what is left out in the summary, with its HIS IDs.

## Using the history from another module

- Nobody calls this module. To appear in the history, write an event with `DeliveryEventRepository::record()` in the transaction that changes the status.
- Other pages link to it: the return that was confirmed (122) says "The return is saved in the delivery history."
