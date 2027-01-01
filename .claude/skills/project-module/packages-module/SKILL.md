---
name: packages-module
description: Requirements and build guide for the MedsPoint packages module (Packages and delivery requests wireframes, F6 and screens 71 to 75). Use whenever work touches packages, the Packages page and its tabs (To pack, Ready, Out for delivery, Delivered), Pack order, medicines in the package, barcodes and scanning them, Mark package ready, package IDs such as PK-2012, or the ready date and time, in backend/ or frontend/, and when another module (orders, delivery requests, riders, returns) packs an order, or finds, shows or scans a package.
---

# Packages module

A package is one dispensed order, packed and marked with a barcode. Staff put every medicine in it, attach the barcode, and mark it ready. Then they create the delivery request.

**In scope:** the Packages page with tabs, search and filters, the Pack order form, the package page, and Pack order on the order page.

**Out of scope:** dispensing and stock (Orders, Inventory), the delivery request (`delivery-requests-module`), riders scanning the package, Delivery lists, Returns, and printing labels or barcodes.

## Sources

"Medspoint - Packages and delivery requests wireframes.pdf", received on 1 January 2027: F6 and screens 71 to 75. Screen 68 of the Orders wireframes leads here.

There is no SRS. The PAC IDs, tables, endpoints and permission codes were made for this skill. If an SRS arrives, it wins: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): PAC-01 to PAC-27, permissions, statuses, form fields, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): table, endpoints, packing step by step, code to reuse, where other modules meet it
- [references/screens.md](references/screens.md): screens F6 and 71 to 75, and cases that are not drawn
- [references/open-points.md](references/open-points.md): gaps in the wireframes, questions for the user and client

## Workflow

1. **Find the PAC IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Packages/` and `frontend/src/modules/packages/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Change a table with a new migration.
5. **Test** each PAC ID in `backend/tests/Feature/Packages/`, using the acceptance tests in requirements.md. Run the full suite, because Orders and Deliveries change too.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/packages.php`.

## Rules that are easy to break

**Packing**
- The package and the order's Packed status are saved in one transaction, with the order locked first. There is never one without the other.
- This module is the only way to pack. Do not add another, or an order can become Packed with no barcode.
- The server checks that every medicine of the order was ticked. Compare the sent IDs with the order's items. A count is not enough.
- Show all errors at once: screen 73 has a missing medicine and a missing barcode together.
- Packing does not change the stock. Finish dispensing already took it.
- Pressing the button twice makes one package, and the second press uses no number.

**Barcode**
- Two packages never have the same barcode. The unique index decides. The check before saving is only for the friendly message.
- Save it as text. As a number, `0078050` loses its zeros.
- A scanner types the number and then presses Enter. Enter in this field must not submit the form (N).
- The barcode is on the outside of the package. It must not contain an NHS number.

**Statuses**
- A package has no status column. "To pack", "Ready", "Out for delivery" and "Delivered" are worked out from the order, so the two can never disagree.
- "To pack" is an order with `dispensed_at` and the status `dispensing`. It has no package row and no ID yet. Do not create an empty package for it.
- The tabs must add up to All: 1 + 8 + 5 + 37 = 51. A failed delivery therefore needs a tab, although none is drawn (open point B3).

**Linked modules**
- Packages uses Orders. Orders must not use Packages. The package list also needs the delivery request, and Deliveries needs the package. Avoid the circle with two small read-only classes, `PackageLookup` and `DeliveryLookup`, that use no other module.
- The delivery request in the list is the newest one of the order. A cancelled one does not count: the row offers "Create delivery request" again.

**Privacy**
- Riders get 403 on every endpoint here. These pages show medicines and the NHS number.
- Return the NHS number through `NhsNumber::for()`, which masks it without `patients.view_nhs_number`.
- Search is a POST, so that names stay out of URLs. Keep names and medicines out of logs.

**List**
- `PK-10000` sorts before `PK-1001` as text. Order by the number.
- Load the patients and delivery requests for the whole page together, not once per row.

## What can be built now

Checked on 1 January 2027. Do not create stand-in tables or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| Permissions, Patients, Orders with dispensing | built | everything | |
| Delivery requests | built | "Create delivery request", the Delivery request column | |
| Reminders | built | "The next reminder is on ..." | |
| Rider app | not built. Riders and Delivery lists are built | Out for delivery, Delivered | The two tabs exist and stay empty |
| Failed deliveries, Returns | built | a returned package | Its page says that it is back. It stays in the tab Out for delivery (B3) |

**State:** PAC-01 to PAC-27 and "Change barcode" (B2) were built on 1 January 2027. Nothing sets Out for delivery, Failed or Delivered yet, so those tabs stay empty. Where it is:

- Backend: `backend/app/Domains/Packages/`, `backend/app/Domains/Orders/Services/PackingService.php`, `backend/config/packages.php`, tests in `backend/tests/Feature/Packages/`. API: `docs/modules/Packages.md`
- Website: `frontend/src/modules/packages/`. The status badge is `OrderStatus.vue`, and the tabs are `ListTabs.vue`

Before the migration runs on a database that has packed orders, see open point A2: they would have no package.

List what is left out in the summary, with its PAC IDs.

## Using packages from another module

- Deliveries reads the package ID and ready time of an order through `PackageLookup`. It does not copy them.
- The rider app finds a package by its barcode. It must check that the package belongs to a delivery of that rider, and returns no medicines.
- Nobody sets a package status. Move the order through the Orders module, and the package follows.
