---
name: orders-module
description: Requirements and build guide for the MedsPoint prescription orders module (Orders wireframes, F3 and screens 60 to 70). Use whenever work touches prescription orders, the Enter order form, how an order came (new from GP, NHS App, eRD batch, website, BeWell app, pharmacy staff), RXWeb order references, days of supply and medicine end dates, order statuses and tabs, the To dispense list, "Not enough stock", dispensing and checking medicines, Pack order, or order progress, in backend/ or frontend/, and when another module (patients, GP requests, reminders, inventory, packages, deliveries) creates, lists, changes the status of or points to an order.
---

# Orders module

An order is a prescription that staff copy by hand from RXWeb, which is not linked to Medspoint. Staff enter it, check each medicine while dispensing, and pack it. Delivery then moves it to Delivered, and the next reminder starts.

An order comes in one of 3 ways:

1. **New prescription from GP**, after an appointment. No GP request.
2. **Repeat through NHS App or GP**, including eRD batches. No GP request in Medspoint, because the GP has already approved it.
3. **Repeat through Medspoint**: website, BeWell app or pharmacy staff. Needs an approved GP request.

**In scope:** lists and tabs, search and filters, the order form, order details and progress, the stock check, dispensing, handing over to packing.

**Out of scope:** any connection to RXWeb. Stock levels belong to Inventory, barcodes to Packages, screens 33 and 35 to Deliveries, reminder dates and sending to Reminders, approval to GP requests.

**There is no SRS for this module yet.** The only source is the wireframe PDF. The OR IDs, permission codes, tables and endpoints were made for this skill. If an SRS for orders arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): OR-01 to OR-54, permissions, statuses, form fields, date rules, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): proposed tables, database rules, endpoints, which statuses each action accepts
- [references/screens.md](references/screens.md): wireframe screens F3 and 60 to 70, and screens with no design
- [references/open-points.md](references/open-points.md): gaps and contradictions in the wireframes, questions for the client and pharmacist

## Workflow

1. **Find the OR IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Orders/` and `frontend/src/modules/orders/`, then at the modules under "What can be built now". If one that the task needs is missing, tell the user before writing migrations.
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. Ask only about points that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add the domain to `DomainServiceProvider`.
5. **Test** each OR ID in `backend/tests/Feature/Orders/`, using the acceptance tests in requirements.md. Run the full suite.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Build them as written, but keep their numbers, such as the page size and the 30 day filter, in one config file.

## Rules that are easy to break

**Dates**
- The start date counts as day 1: `ends_on = start_date + days_of_supply - 1`. 23/12/2026 with 30 days ends on 21/01/2027, not 22/01.
- The end date counts too: `first_reminder = ends_on - (days_before - 1)`. An end date of 21/01/2027 with 10 days gives 12/01/2027.
- The server works out both. Never accept `ends_on` from the client. The form may show it while typing.
- "Today" is the date in the UK, not in UTC.

**Entering an order**
- The way the order came decides which fields are required. Check this on the server, and refuse a GP request on ways 1 and 2.
- An eRD batch never sets a reminder, even if the request says so.
- For way 3, the GP request must belong to this patient (or a linked record), be approved or partly approved, and only its approved medicines may be used. Check this again when saving, in the same transaction.
- The unique index decides whether an RXWeb order reference is used. A check before saving is only for the friendly message. When editing, leave out the order itself.
- The RXWeb order reference (RX-ORD-7805) is not the patient's RXWeb reference (RX-50001).
- Show all field errors at once: screen 63 has a used reference and a wrong quantity together.
- Refuse an inactive patient on the server. If the patient record is linked, save on its main record.

**Stock**
- "Not enough stock" is worked out from the stock now. It is not a saved status, so it clears by itself when stock is added.
- Add up the rows of one order that use the same stock item before comparing.
- Stock goes down once, at Finish dispensing: 420 becomes 390 on screens 66 and 68. Lock the stock rows, check again, then take the stock, set `dispensed_at` and write the event in one transaction. Two staff can dispense two orders from the same stock.
- Lock stock rows in ID order, so that two orders with the same medicines do not block each other.
- Pressing Finish twice takes the stock once.

**Statuses**
- After Finish, the order is still "Dispensing" until it is packed (screen 68). Use `dispensed_at` to tell the two apart, not a new status.
- Finish is refused unless every medicine is checked, on the server. Disabling the button is not enough.
- Only Packages and Deliveries set Packed, Out for delivery, Delivered and Failed, through this module's service. No endpoint accepts a status from the client.
- Tab counts must add up to All: 11 + 3 + 4 + 9 + 37 = 64. Failed orders need a tab for this to hold (open point B1).

**Privacy and history**
- Without `patients.view_nhs_number`, show only the last 4 digits, as in the `patients-module` skill.
- Search is a POST, so that names stay out of URLs. Keep names, medicines and NHS numbers out of logs. An unhandled duplicate-key error writes its values to the log.
- Riders get 403 on every endpoint here, and the rider API never returns medicines.
- Medicine names, strength and form are copied to the order. Later changes to the medicines list do not alter old orders.
- Never delete orders, items or events. Do not expose `BaseRepository::delete()`.

**List**
- Load the medicines, stock and patients for the whole page together, not once per row.
- `ORD-10000` sorts before `ORD-1001` as text. Order by a number.
- To dispense is oldest first. All is newest first.

## What can be built now

Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | For | Without it |
| --- | --- | --- |
| Permissions (`auth-module`) | everything | Build it first |
| Patients, GP surgeries, GPs (`patients-module`) | everything | Build it first |
| Medicines | choosing a medicine, strength and form: OR-19 | Orders cannot be entered. Ask the user how to continue |
| GP requests (`gp-requests-module`) | way 3: OR-15, 16 | Offer ways 1 and 2 only |
| Inventory | stock: OR-29 to 33, 39, 40 | Do not show "In stock" without data. Ask before letting dispensing start without a stock check |
| Packages (`packages-module`) | barcode, Packed: OR-41 to 43 | Built on 1 January 2027. Pack order opens its form (screen 72), and only `PackingService` sets Packed |
| Deliveries | OR-44 to 47 | Delivery requests were built on 1 January 2027: a packed order offers Create delivery request, then View delivery. Nothing sets Out for delivery, Delivered or Failed until the rider modules exist, so OR-45 to 47 wait |
| Reminders | next reminder: OR-22 to 24, 48 | Built on 1 January 2027. Saving an order plans its reminders |

List what is left out in the summary, with its OR IDs.

## Using orders from another module

- Patients: the Orders tab uses this module's search, filtered by patient, and includes linked records.
- GP requests: Enter order opens the form with way 3, the patient, the request and its approved medicines. A decision cannot be corrected once an order points to the request, so check that through this module's service.
- GP requests also reads end dates from here, for grouping and the synchronisation flag.
- Reminders: read end dates and `set_reminder` from here. Do not work them out again.
- Packages and Deliveries: call this module's service to move the status, with the time and person. It checks the allowed change and writes the event.
