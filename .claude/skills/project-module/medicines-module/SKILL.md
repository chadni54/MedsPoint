---
name: medicines-module
description: Requirements and build guide for the MedsPoint medicine and product management module. Use whenever work touches the medicines list or the Medicines page, adding, editing or deactivating a medicine or product, product IDs, RXWeb product references, medicine names and product (brand) names, strength, dosage form, units, pack size, product status, duplicate medicines, MedicineService, the medicines table, unique_key or medicine_key, in backend/ or frontend/, and when another module (GP requests, orders, reminders, inventory) chooses, copies, searches or compares medicines.
---

# Medicines module

The list of medicines and products that the pharmacy uses. Staff choose from it on a GP request and an order, reminders take their medicines from orders, and Inventory counts the stock of each row.

**In scope:** the list, search and filter, add, edit, make inactive, and these fields: product ID, RXWeb product reference, medicine name, product name, strength, dosage form, pack size, product status.

**Out of scope:** any connection to RXWeb, which is not linked to Medspoint: staff copy its reference by hand. Stock, batches, levels and forecast belong to Inventory. Prices and suppliers are not planned.

**Sources are thin.** The only source is one table row from the client: "Medicine / product management. Manage medicines & products", with the 8 fields above. There is no SRS and there are no wireframes. The MED IDs, rules, columns and screens were made for this skill. If an SRS or wireframes arrive, they win: update these files first.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): the 8 fields, MED-01 to MED-20, permissions, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): the table, the three keys, migration, endpoints, who uses a medicine
- [references/screens.md](references/screens.md): the page, and the forms that choose a medicine
- [references/open-points.md](references/open-points.md): questions for the user, client and pharmacist

## Workflow

1. **Find the MED IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Medicines/` and `frontend/src/modules/medicines/`. The endpoints are in `docs/modules/Medicines.md`.
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. Ask only about points that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model.
5. **Test** each MED ID in `backend/tests/Feature/Medicines/`, using the acceptance tests in requirements.md. Run the full suite, because four modules read this list.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

## What is built

**State:** all 8 fields were built on 1 January 2027, backend and website, with the suggestions in open-points.md. The client has not approved them.

Not built: import from RXWeb (C5), a history of changes to a medicine (C6), management by pharmacy staff (C1).

Medicines from before have a product ID, but no dosage form, product name or RXWeb reference. Do not fill these with guesses. They stay empty until staff enter them.

## Rules that are easy to break

**Which medicine is the same**
- `unique_key` refuses the same row twice in this list. It is made of name, strength, unit, product name and dosage form. Another field that tells two products apart must be added to it, and existing keys worked out again in the migration.
- A medicine without a dosage form blocks adding the same one with a form. The index cannot see this, so `MedicineService::add()` checks it.
- `nameKey()` is saved as `medicine_key` on GP requests, orders and reminders. They compare it to stop a patient getting the same medicine twice, and to end reminders. **Do not add the product name to it:** a brand and its generic would stop matching, and old rows would no longer match new ones.
- Keys ignore letter case and spaces. "20mg" and "20 mg" are one strength in `unique_key`.
- Let the unique index decide, and turn its error into the friendly message, as `MedicineService::refusingRepeats()` does. It looks up which index failed, so that the message lands on the right field.

**References and IDs**
- There are three IDs. `id` is the uuid used by the API and other tables. The product ID is a readable code for staff, made by the server. The RXWeb product reference is typed by staff.
- Never accept the product ID from the client, and never change or reuse one. Use `NumberSequence`, inside a transaction.
- The RXWeb product reference is not the RXWeb order reference (RX-ORD-7805) or the patient's RXWeb reference (RX-50001). Do not enforce a form, because nobody has given one.
- Save an empty RXWeb reference as null, not as an empty string. The unique index allows many nulls but only one empty string.

**Dosage form, unit and pack size**
- The unit is what a quantity counts: tablets, ml. The dosage form is what the medicine is: "oral solution", "gastro-resistant capsule". An oral solution is counted in ml. Do not replace one with the other.
- All quantities, stock and levels are in the unit. It cannot change once the medicine has stock, an order or a GP request (INV-20), and neither can the strength. Keep that check.
- The units that fit a form are listed twice: `DosageForm::fits()` and `DOSAGE_FORMS` in `medicines/labels.js`. Change both.
- Pack size is how many of the unit are in one pack. It only helps to type stock in. Changing it never changes the stock.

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
- Changing the list needs `settings.manage`. Reading it needs the gate `choose-medicines`, because the forms of other modules load it. Riders get 403.
- `GET /medicines` returns everything without pages, and the forms depend on that. If the page gets server search or pages, give the forms their own way to load all choices first.

## Using medicines from another module

- Call `MedicineService::findMany()`. Do not query the table.
- Point to a medicine with `medicine_id`, and copy `name`, `strength`, `unit` and `nameKey()`.
- Show it with `fullLabel()`, "Omeprazole 20 mg (Losec, capsule)", where staff handle the product, as in Orders and Inventory. Use `label()`, "Omeprazole 20 mg", in texts for the GP and patient. Write quantities with `MedicineUnit::quantity()`.
- Use `medicine_key` to compare treatments across tablets and capsules, and `medicine_id` for stock.

List what is left out in the summary, with its MED IDs.
