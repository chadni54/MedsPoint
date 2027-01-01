---
name: returns-module
description: Requirements and build guide for the MedsPoint returns module (Failed deliveries, returns and delivery history wireframes, F12 and screens 117 to 122). Use whenever work touches the Returns page, a package that a rider brings back to the pharmacy, Confirm return, the Waiting or Returned badges, who received a returned package and when, or the Returned to pharmacy status, in backend/ or frontend/, and when another module (failed deliveries, rider app, packages, orders, inventory, riders) starts, records, reads or reacts to a return.
---

# Returns module

A package that could not be delivered comes back. It stays in Returns until a member of staff has it in their hands and confirms that.

**In scope:** the Returns page with tabs, search and filters, the page of one return, and Confirm return.

**Out of scope:** the failed attempt, the button that starts a return and the Reschedule form (`failed-deliveries-module`), the history (`delivery-history-module`), the rider app, putting medicine back into stock or destroying it, and medicines that patients bring back themselves.

## Sources

"Medspoint - Failed deliveries, returns and delivery history wireframes.pdf", received on 1 January 2027: F12 and screens 117 to 122. Screens 113 and 114, which start a return, are in `failed-deliveries-module`.

There is no SRS. The RET IDs, tables and endpoints were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): RET-01 to RET-26, permissions, form fields, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): table, endpoints, each step in order, changes in other modules
- [references/screens.md](references/screens.md): screens F12 and 117 to 122, and cases that are not drawn
- [references/open-points.md](references/open-points.md): gaps and contradictions, questions for the user and client

## Workflow

1. **Find the RET IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Returns/` and `frontend/src/modules/returns/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `Returns` to `DomainServiceProvider`. Build it together with `failed-deliveries-module`.
5. **Test** each RET ID in `backend/tests/Feature/Returns/`, using the acceptance tests in requirements.md. Run the full suite, because Deliveries and Riders change too.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/returns.php`.

## Rules that are easy to break

**Confirming**
- Only staff confirm. The rider's "brought back" is a claim, and the confirmation is the proof that the pharmacy has the medicine. Never set one from the other.
- The server sets who confirmed and when. Never accept a name or time from the client.
- The tick is required on the server too: `accepted`. A disabled button is not a check.
- Confirm once. Lock the order and request, then check again. A second confirmation must not replace the first person.
- A confirmation is never changed or taken back.

**Statuses**
- The request stays Failed while the package is on its way, and becomes Returned when staff confirm.
- "Waiting" and "Returned" are worked out from `confirmed_at`. There is no status column.
- The order stays Failed after a return (open point B1). Do not set it to Packed: the package would show as Ready, and staff could make a second delivery request.

**Stock**
- A return never changes the stock. Whether returned medicine can be used again is decided by a pharmacist, not by Medspoint (open point C1).

**Who has the package**
- Until staff confirm, the rider has it. The rider cannot be made inactive before that (FAIL-39).
- Do not end the assignment at confirmation. Rescheduling ends it.

**Linked modules**
- This module must not use a service of Failed deliveries, which uses `ReturnService`. Read the attempt through the model `DeliveryFailure`.

**Privacy**
- Riders get 401 or 403 on every endpoint here.
- No medicines, address, contact number or NHS number on these pages. Nobody needs them to check a package ID.
- Comments are free text. Refuse an NHS number, keep them out of logs and event `details`, and never use `v-html`.
- Search is a POST, so that names stay out of web addresses.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Packages, Delivery requests, Schedule | built | everything | |
| Failed deliveries (`failed-deliveries-module`) | built | a return starts there | |
| Rider app | not built | "Brought back" and the rider's comment | Staff confirm without them (RET-15). Service method, tested, without an endpoint |

Nothing sets Out for delivery yet, so no delivery can fail and no package can return. See open point A1 of `failed-deliveries-module`.

**State:** built on 1 January 2027, RET-01 to RET-26, backend and website. Where it is: `backend/app/Domains/Returns/`, `frontend/src/modules/returns/`, `docs/modules/Returns.md`.

List what is left out in the summary, with its RET IDs.

## Using returns from another module

- Failed deliveries starts a return with `ReturnService::start()`, inside its own transaction and after its locks.
- The rider app records "brought back" for the rider's own return only. For any other it answers 404.
- Another module reads a return through the relation on `DeliveryFailure`, and never changes it.
