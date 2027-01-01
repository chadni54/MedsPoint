---
name: medicines-module
description: Requirements and build guide for the MedsPoint medicine and product management module (Medicines and inventory wireframes, F16 and screens 142 to 148). Use whenever work touches the medicines list or the Medicines page, adding, editing or deactivating a medicine or product, product IDs, RXWeb product references, dm+d codes, medicine names and product (brand) names, strength, dosage form, units, pack size, product status, duplicate medicines, MedicineService, the medicines table, unique_key or medicine_key, in backend/ or frontend/, and when another module (GP requests, orders, reminders, inventory) chooses, copies, searches or compares medicines.
---

# Medicines module

The list of medicines and products that the pharmacy uses. Staff choose from it on a GP request and an order, reminders take their medicines from orders, and Inventory counts the stock of each row.

**In scope:** the list, search and filters, add, the page of one medicine, edit, make inactive, and these fields: product ID, medicine name, product name, strength, dosage form, pack size, RXWeb product reference, dm+d code, product status.

**Out of scope:** any connection to RXWeb or to the NHS dictionary (dm+d): staff copy the details by hand. Stock, batches and forecast belong to Inventory. Prices and suppliers are not planned.

## Sources

1. "Medspoint - Medicines and inventory wireframes.pdf", received on 1 January 2027: F16 and screens 142 to 148. The screens from 149 are in `inventory-module`.
2. One row of the client's feature table: "Medicine / product management. Manage medicines & products", with 8 fields.

The module follows the wireframes, with the decisions in section D of open-points.md. There is no SRS. The MED IDs, rules, tables and endpoints were made for this skill.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): the fields, MED-01 to MED-28 with their state, permissions, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): the table, the three keys, migration, endpoints, who uses a medicine
- [references/screens.md](references/screens.md): screens F16 and 142 to 148, where the built pages differ, and the forms that choose a medicine
- [references/open-points.md](references/open-points.md): questions for the user, client and pharmacist

## Workflow

1. **Find the MED IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Medicines/` and `frontend/src/modules/medicines/`. The endpoints are in `docs/modules/Medicines.md`.
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. Ask only about points that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model.
5. **Test** each MED ID in `backend/tests/Feature/Medicines/`, using the acceptance tests in requirements.md. Run the full suite, because four modules read this list.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

## What is built

All of MED-01 to MED-28, backend and website, on 1 January 2027. Not built: import from RXWeb (C5), a history of changes to a medicine (C6).

Medicines from before may have no dosage form, product name, pack size or reference. Do not fill these with guesses. They stay empty until staff enter them, and must not block a change of status.

## Rules that are easy to break

**Which medicine is the same**
- `unique_key` refuses the same row twice in this list. It is made of name, strength, unit, product name, dosage form and pack size. Another field that tells two products apart must be added to it, and existing keys worked out again in the migration.
- An old medicine without a product name, dosage form or pack size blocks adding the same one with them. The index cannot see this, so `MedicineService::incompleteTwin()` checks it.
- `nameKey()` is saved as `medicine_key` on GP requests, orders and reminders. They compare it to stop a patient getting the same medicine twice, and to end reminders. **Do not add the product name to it:** a brand and its generic would stop matching, and old rows would no longer match new ones.
- Keys ignore letter case and spaces. "20mg" and "20 mg" are one strength in `unique_key`.
- Let the unique index decide, and turn its error into the friendly message, as `MedicineService::refusingRepeats()` does. It looks up which index failed, so that the message lands on the right field.

**References and IDs**
- There are three IDs. `id` is the uuid used by the API and other tables. The product ID is a readable code for staff, made by the server. The RXWeb product reference is typed by staff.
- Never accept the product ID from the client, and never change or reuse one. Use `NumberSequence`, inside a transaction.
- Save the dm+d code as text, also in the API: it can have 18 digits, and JavaScript rounds such numbers.
- The RXWeb product reference is not the RXWeb order reference (RX-ORD-7805) or the patient's RXWeb reference (RX-50001). Do not enforce a form, because nobody has given one.
- Save an empty RXWeb reference or dm+d code as null, not as an empty string. The unique index allows many nulls but only one empty string.

**Dosage form, unit and pack size**
- The unit is what a quantity counts: tablets, ml. The dosage form is what the medicine is: "oral solution", "gastro-resistant capsule". An oral solution is counted in ml. Do not replace one with the other.
- All quantities and stock are in the unit. It cannot change once the medicine has stock, an order or a GP request (INV-20), and neither can the strength. Keep that check.
- The units that fit a form are listed twice: `DosageForm::fits()` and `DOSAGE_FORMS` in `medicines/labels.js`. Change both.
- Pack size is how many of the unit are in one pack, or box. The stock is saved in the unit, and Inventory divides by the pack size to show boxes. Changing the pack size would change the number of boxes, so refuse it while there is stock (MED-28).

**Changing a medicine**
- Requests, orders and reminders hold a copy of the name, strength and unit. Orders also copy the product name and dosage form. A change here must not alter them, and a form that edits an old one keeps the old words.
- GP requests are emailed to the GP with the name and strength as written here. A spelling mistake goes to the GP.
- Never delete a medicine, and add no delete method. Make it inactive.
- An inactive medicine cannot be chosen, but stays on orders and requests that already have it. Check this on the server too. Its stock stays visible in Inventory.
- PATCH changes only the fields that are sent. Keep it so: a form that does not know a new field must not empty it.

**Stock**
- Only Inventory's `StockService` writes stock. Do not bring back a stock field or dialog here.
- `stock_quantity` in the answer is `usableStock()`, without expired batches. Load `batches` for the whole list, not once for each row.

**Access**
- The pages need `medicines.view`, and changing the list `medicines.manage`. Reading the list needs the gate `choose-medicines`, because the forms of other modules load it. Riders get 403.
- `GET /medicines` returns everything without pages, and the forms depend on that. If the page gets server search or pages, give the forms their own way to load all choices first.

## Using medicines from another module

- Call `MedicineService::findMany()`. Do not query the table.
- Point to a medicine with `medicine_id`, and copy `name`, `strength`, `unit` and `nameKey()`.
- Show it with `fullLabel()`, "Omeprazole 20 mg capsules" or "Omeprazole 20 mg (Losec, capsule)", where staff handle the product, as in Orders. It says nothing twice. `productDetails()` on the website does the same for the select boxes: keep them alike. Use `label()`, "Omeprazole 20 mg", in texts for the GP and patient. Write quantities with `MedicineUnit::quantity()`.
- Use `medicine_key` to compare treatments across tablets and capsules, and `medicine_id` for stock.

List what is left out in the summary, with its MED IDs.
