---
name: riders-module
description: Requirements and build guide for the MedsPoint riders module (Riders, delivery lists and schedule wireframes, F8 and screens 81 to 90). Use whenever work touches riders, the Riders page, Add or Edit rider, rider IDs such as RD-1001, in-house or freelance riders, a rider's contact number, status or availability, temporary PINs, Reset PIN, locked PINs, or Mark inactive, in backend/ or frontend/, and when another module (schedule, delivery lists, delivery requests, authentication, rider app) finds, checks, lists or locks a rider.
---

# Riders module

A rider delivers packages for the pharmacy, as its own rider (in-house) or as a freelancer. Staff add riders, give them a rider ID and a temporary PIN for the rider app, and mark them inactive when they stop.

**In scope:** the Riders page with tabs, search and filter, add, view and edit a rider, Reset PIN, mark inactive and active, and the deliveries of one rider on one day.

**Out of scope:** assigning deliveries (`schedule-module`), grouping them (`delivery-lists-module`), signing in with the PIN and choosing a new one (`auth-module`), and the rider app.

## Sources

1. **"Medspoint - Riders, delivery lists and schedule wireframes.pdf"**, received on 1 January 2027: F8 and screens 81 to 90
2. `auth-module`: AUTH-19 to 25, 34 and 35, the `rider_profiles` table, and the codes `riders.manage` and `riders.reset_pin`. They come from SRS 01 and win on PINs and sign in

The RID IDs, and the tables and endpoints that `auth-module` does not have, were made for this skill. If an SRS for riders arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): RID-01 to RID-37, permissions, form fields, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, endpoints, each step in order, code to reuse
- [references/screens.md](references/screens.md): screens F8 and 81 to 90, and cases that are not drawn
- [references/open-points.md](references/open-points.md): gaps and contradictions, questions for the user and client

## Workflow

1. **Find the RID IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Riders/` and `frontend/src/modules/riders/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `Riders` to `DomainServiceProvider`.
5. **Test** each RID ID in `backend/tests/Feature/Riders/`, using the acceptance tests in requirements.md. Run the full suite, because Authentication changes too.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/riders.php`, and the PIN numbers in `config/authentication.php`.

## Rules that are easy to break

**A rider is a user**
- A rider is a `users` row with the type `delivery_rider` and one `rider_profiles` row. Save both in one transaction.
- **Every query here is limited to `user_type = delivery_rider`.** All three staff types have `riders.manage`. Without the limit, a dispatcher can send an administrator's ID to these endpoints and edit or deactivate that account. Answer 404 for any other user.
- `UserRepository::findForUpdate()` finds every user type. Do not use it here without that check.
- The user type, rider ID, PIN and lock are never taken from the request. Riders get no permission codes.

**PIN**
- The server makes the temporary PIN with `random_int()`, as 6 digits with leading zeros, and refuses simple ones (AUTH-20). Keep it as text: as a number, `048213` loses its zero.
- Save only the hash, with `must_change_pin` true. The plain PIN is in the one response that creates it, and nowhere else: not in `auth_events`, a log, a job, an email, a flash message or the web address.
- Send that response with `Cache-Control: no-store`. Mark the PIN parameter with `#[\SensitiveParameter]`.
- In the website, keep the PIN in the memory of the page only. Never put it in `localStorage` or a list store. After leaving or reloading the page, it is gone.
- Reset PIN clears the lock and the count of wrong tries, and ends every session of the rider with `SessionRepository::endAll()`, in the same transaction.
- Staff never see whether a PIN is right, and no endpoint returns `pin_hash`. Add it to `$hidden`.

**Status**
- There are two ways to make a rider inactive: the button (screen 89) and the Status field on Edit (screen 86). Both call the same service method. Otherwise the field gets past the check for open deliveries.
- Lock the rider, then count the open deliveries, then save. Assigning locks the same row first, so that a delivery cannot be given to a rider at the moment they become inactive.
- An inactive rider loses every session at once. Making them active again gives a new temporary PIN (auth-module, Account status).
- Never delete a rider. Old deliveries keep their rider.

**Availability**
- The rider sets it in the app. Staff only see it: there is no staff endpoint for it.
- Availability is not status. An inactive rider cannot sign in. A rider who is not available can, and keeps the deliveries they have.

**Privacy**
- Riders get 403 or 401 on every endpoint here. Their app gets its own endpoints.
- A rider is a person too: keep names and contact numbers out of logs and web addresses. Search is a POST.
- The deliveries on the rider page need `deliveries.view`. They never show medicines or an NHS number.

**List**
- `RD-10000` sorts before `RD-1001` as text. Order by the number.
- Count the deliveries of all riders on the page in one query, not once per row.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Users, permissions, `riders.manage`, `riders.reset_pin` | built | everything | |
| `delivery_rider` user type, Sanctum tokens | built | sessions that end | |
| `rider_profiles` table | not built, described in `auth-module` | everything | This module creates it |
| Schedule (`schedule-module`) | not built | Deliveries today, the deliveries table, the check for open deliveries | Show 0 and "No deliveries assigned yet". Nobody can have open deliveries yet |
| Rider sign in and rider app | not built | using the PIN, "Set" and "Locked", availability | Every PIN is "Temporary" and every rider is available |

**State:** nothing is built yet. Build this module first, then Delivery lists, then Schedule.

List what is left out in the summary, with its RID IDs.

## Using riders from another module

- Schedule and Delivery lists read riders through `RiderLookup`, a small class that uses no other module. To assign, they call its `lockAssignable()`, which refuses an inactive or unavailable rider.
- This module reads deliveries only through `AssignmentLookup` of Schedule. Neither lookup may use another service, so that there is no circle.
- The rider app is for the rider who is signed in. It takes the rider from the token, never from the request.
