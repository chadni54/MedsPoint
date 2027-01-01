# Screens

**There are no wireframes for Medicines.** The screens were designed while building, on 1 January 2027. If wireframes arrive, follow those. The shared layout is in the `patients-module` skill.

## Medicines page (`MedicinesPage.vue`)

At `settings/medicines`, in the Pharmacy group of the sidebar, between Orders and Inventory, for `settings.manage`.

- Columns: Product ID, Medicine with the product name below it, Strength, Form, Pack size, RXWeb ref, In stock, Status, Action
- Search in the browser: name with strength, product name, product ID and RXWeb ref
- Filter: All statuses, Active, Inactive
- Empty: "No medicines yet" or "No medicine found"
- An empty field shows "—".
- "In stock" links to Inventory with `inventory.view`.
- Status uses `StatusBadge`, with text and not only colour.

## Add and edit (`MedicineDialog.vue`)

One dialog for both. The fields:

1. Medicine name *, hint: "The generic name, such as Omeprazole. It is sent to the GP as written here."
2. Product name, hint: "The brand, if there is one, such as Losec."
3. Strength, hint: "Leave it empty if the medicine has none."
4. Dosage form *
5. Unit *. Only units that fit the form are shown. For a new medicine, choosing a form proposes one
6. Pack size, with the unit in its label
7. RXWeb product reference, hint: "Copy it from RXWeb."
8. Active

- When editing, show the product ID as text, not as a field.
- A medicine from before has no dosage form. It can be saved without one, and then the field is not sent.
- A refused unit shows its error at the unit. The dialog stays open with what was typed.

## Forms that choose a medicine

| Form | How |
| --- | --- |
| `OrderMedicineRows.vue` | selects for name, strength and form. The form shows the dosage form, or the unit when there is none, and the product name |
| `MedicineRows.vue` in GP requests | selects for name and strength. Adds the form and product name when two have the same strength |

Both load the whole list with `medicineService.all()`, and hide inactive medicines except those already on the record.

Both use `productDetails()` in `medicines/labels.js` (MED-19). Without it, two products with the same name and strength would look the same, and staff could not see which stock they choose.
