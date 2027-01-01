---
name: delivery-requests-module
description: Requirements and build guide for the MedsPoint delivery requests module (Packages and delivery requests wireframes, F7 and screens 76 to 80 and 33 to 35). Use whenever work touches delivery requests, the Delivery requests page, Create delivery request, copying details from RXWeb, request IDs such as DR-3101, delivery type (Normal, Special or Same day), delivery date, the address, neighbour or note for the rider, delivery statuses such as Scheduled, or the Deliveries tab and Current delivery card on the patient record, in backend/ or frontend/, and when another module (patients, orders, packages, delivery lists, riders, reminders) creates, lists, reads or changes the status of a delivery.
---

# Delivery requests module

A delivery request says that one packed order goes to one address on one date. Staff create it when the medicine is ready. Later modules then assign a rider and record the result.

**In scope:** the Delivery requests page with search and filters, create, view, edit and cancel a request, its history, and its places on the patient record and the order page.

**Out of scope:** Packages and barcodes, Delivery lists, Schedule, Riders and assigning them, Failed deliveries, Returns, Delivery history, the rider app, messages to patients and their secure link. Each has its own item in the sidebar and is not built.

## Sources

1. **"Medspoint - Packages and delivery requests wireframes.pdf"**, received on 1 January 2027: F7, screens 76 to 80, and new versions of 33 to 35. It wins over the others
2. Two rows of the client's feature table, in the MVP proposal v1.0, section 5: "Create delivery request" and "Manage delivery requests"
3. Wireframes "Patients and customers v2": screens 16, 21 and 25. Its versions of 33 to 35 are replaced
4. Wireframes "Orders": F3, 68, 69 and 69a

There is no SRS. The DEL IDs, permission codes, tables and endpoints were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): the client's fields, DEL-01 to DEL-49, permissions, statuses, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, database rules, endpoints, which statuses each action accepts, code to reuse
- [references/screens.md](references/screens.md): screens 76 to 80, 33 to 35 and 16, and what is not drawn
- [references/open-points.md](references/open-points.md): contradictions and questions for the user and client

## Workflow

1. **Find the DEL IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Deliveries/` and `frontend/src/modules/deliveries/`, then at the table under "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. Ask only about points that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `Deliveries` to `DomainServiceProvider`.
5. **Test** each DEL ID in `backend/tests/Feature/Deliveries/`, using the acceptance tests in requirements.md. Run the full suite, because Patients and Orders change too.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers, such as the page size and the days for a Normal delivery, in `config/deliveries.php`.

## Rules that are easy to break

**Creating a request**
- Lock the order first, then check its status and save the request, in one transaction. Two staff can create a request for the same order at the same moment.
- One order has one open request. A unique index on a generated column decides this, and its error becomes the friendly message. A plain unique index on `order_id` is wrong: after a failed delivery the same order gets a new request (DR-2866 and DR-2871 on screen 16 are both ORD-1121).
- One patient may have several open requests, for different orders. Show the warning of screen 33 and do not refuse.
- The order must belong to this patient or a linked record. The address is sent as text and goes to this request only.
- Call `PatientService::forNewWork()`. It refuses an inactive patient and returns the main record.
- Creating a request does not change the order. It stays Packed until a rider leaves with it.

**Copies**
- The request keeps its own address, postcode and note (PAT-34, PAT-52). `patient_address_id` only says which saved address has the same text, and is empty for a typed one. Never read the address to deliver to through it.
- The note starts with the patient's `delivery_note` in the form. What staff save belongs to this request only, and does not change the patient. An emptied note stays empty: do not put the patient's note back.

**Dates**
- "Today" is the UK date: use `UkDate::today()`.
- For a same-day delivery the server sets the date to today. Do not trust a date from the client.
- An open request whose date has passed stays open. Do not change its status or date automatically.

**Statuses**
- No endpoint accepts a status from the client. Each step has its own service method, which locks the row, checks the status before it and writes an event in the same transaction.
- The order has its own status. When a later step moves both, call a method of the Orders module in the same transaction, and lock the order before the request everywhere.
- Never delete a request or an event. Cancel keeps the record. Do not expose `BaseRepository::delete()`.
- Stock does not change here. Dispensing already took it, and a failed or cancelled delivery does not put it back.

**Privacy**
- Riders get 403 on every endpoint here. Their app gets its own endpoints later: name, address, neighbour and note only, never medicines, the NHS number or the order's RXWeb reference.
- The note and neighbour are shown to riders. Show the hint "Do not write medicine details here", and refuse an NHS number in the note.
- The neighbour is a third person. Keep the name out of logs and out of the list.
- Search is a POST, so that names stay out of URLs. Keep names, addresses and notes out of logs and out of event `details`.
- The new wireframes show the NHS number on the form and the details page (DEL-45, built). Return it only there, through `NhsNumber::for()`, which masks it. Never in the list, and never to a rider.
- On the form, the patient, NHS number and prescription reference come from the order. Never save typed values for them: a request for one patient with the details of another sends medicine to the wrong person (open point B9).

**Messages**
- Screen 35 says "The patient gets a 'Delivery booked' message". No message is sent until Notifications is built, so do not show that text.

**List**
- `DR-10000` sorts before `DR-1001` as text. Order by the number.
- Load the patients and orders for the whole page together, not once per row.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Permissions, Patients, addresses | built | everything | |
| Orders | built, up to Packed | everything | |
| Packages (`packages-module`) | built | package ID, "Package ready" | |
| Riders, Delivery lists, Schedule | not built | `rider_assigned`, the rider's name, time slot, "Assign rider" and the checkboxes of 76a | Show "Not assigned". Every request stays Scheduled or Cancelled |
| Rider app, Failed deliveries, Returns | not built | the later statuses, proof | Do not add buttons that set Delivered or Failed by hand without asking (open point B6) |
| Notifications | not built | "Delivery booked" and its link | Leave out |
| Reminders | built | counting from the delivery date, REM-05 | Keep `CountFrom::Delivery` off until something sets Delivered |

**State:** DEL-01 to DEL-36 were built on 1 January 2027, backend and frontend, and DEL-38 to DEL-48 on the same day, after the new wireframes. DEL-37 (the message to the patient) waits for Notifications, and DEL-49 (one rider for several requests) for Riders. Where it is:

- Backend: `backend/app/Domains/Deliveries/`, `backend/config/deliveries.php`, tests in `backend/tests/Feature/Deliveries/`. API: `docs/modules/Deliveries.md`
- Website: `frontend/src/modules/deliveries/`. Other pages use its components `PatientDeliveries`, `CurrentDelivery` and `OrderDelivery`
- `FormInput` and `FormSelect` pass `class` to the inner field. To make one span two columns, wrap it in a `div`

List what is left out in the summary, with its DEL IDs.

## Using deliveries from another module

- Packages needs the request of each order in its list. It uses the small `DeliveryLookup`.
- Orders and Patients must not use `DeliveryService` on the server, because Deliveries uses both. Orders does not need it: the website asks `POST /deliveries/search` with `patient_id` or `order_id`. Packages uses the read-only `DeliveryLookup`.
- Riders, Delivery lists, Failed deliveries and Returns call this module's service to move a status, with the person and time.
- When something can set Delivered, pass the delivery date to the Reminders module, which sets the dates of waiting reminders.
