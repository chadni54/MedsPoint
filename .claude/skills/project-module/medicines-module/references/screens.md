# Screens

From "Medspoint - Medicines and inventory wireframes.pdf", F16 and screens 142 to 148. Names, numbers and dates are examples. The wireframes are black and grey: use the colours and components of the built pages. The shared layout is in the `patients-module` skill.

The website follows these. "Built" at the end has the differences.

The sidebar has "Medicines" in the Pharmacy group, between Orders and Inventory. It stays marked on all screens here.

## F16 Flow

Add medicine (144), Saved (146), Used in orders (62, `orders-module`), Used in inventory (149, `inventory-module`). Other cases: details are missing (145), details change (147, 148), nothing found (143).

## 142 Medicines

- Heading "Medicines", text "Medicines and products that staff use in orders. All details are entered by hand." Right: "+ Add medicine" (filled)
- Search "Search by medicine, product ID or dm+d code", then Dosage form: All, Status: All

| Product ID | Medicine name | Product name | Strength | Dosage form | Pack size | Status | Action |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MD-3001 | Atorvastatin | Atorvastatin 20 mg tablets | 20 mg | Tablet | 28 | Active | View (outline) |
| MD-3003 | Metformin | Metformin 500 mg tablets | 500 mg | Tablet | 56 | Active | View (outline) |
| MD-3004 | Omeprazole | Omeprazole 20 mg capsules | 20 mg | Capsule | 28 | Active | View (outline) |

Below: "6 of 24". The badge is light grey. There is no stock column and no RXWeb reference.

## 143 No results

Box: "No medicines found", "Check the spelling, or add the medicine.", "Clear filters" (outline). The search, filters and "+ Add medicine" stay.

## 144 Add medicine

"← Medicines", heading "Add medicine", text "Copy the details by hand. Check that the medicine is not already in the list." A page with one card, not a dialog.

| Row | Fields |
| --- | --- |
| 1 | Medicine name *, Product name * |
| 2 | Strength *, Dosage form * (select), Pack size * |
| 3 | RXWeb product reference, dm+d code |
| 4 | Product status * (select, "Active") |

Placeholders: "For example Atorvastatin", "Name on the pack", "For example 20 mg", "Copy the code if you have it". Below: "Medspoint creates the product ID when you save." Right: "Cancel" (outline), "Save medicine" (filled).

The wireframes have no Unit field. See "Built" (D3).

## 145 Missing details

Maroon box above the card: "The medicine is not saved", "Complete the marked fields." Each wrong field has a maroon border and its message below. What was typed stays.

## 146 Medicine added and 147 Details

One page. 146 has a blue box at the top: "Atorvastatin 20 mg tablets is added", "Staff can now choose it in an order."

"← Medicines", heading "Atorvastatin" with the badge "Active", below "MD-3001 · Atorvastatin 20 mg tablets". Right: "View stock" (outline), which opens 152, and "Edit medicine" (filled).

| Card | Lines |
| --- | --- |
| Medicine | Strength: 20 mg / Dosage form: Tablet / Pack size: 28 / Product status: Active |
| References | Product ID: MD-3001 / RXWeb product reference: RX-PRD-2201 / dm+d code: not added / Added by Ella Brooks on 22/12/2026 |

An empty reference says "not added".

## 148 Edit medicine

"← Atorvastatin", heading "Edit medicine", below "MD-3001 · Atorvastatin 20 mg tablets". The same card as 144. Below the fields: "An inactive medicine cannot be chosen for a new order." Right: "Cancel", "Save changes" (filled).

## Not drawn

- After Save changes: 147 with a blue box, "Atorvastatin 20 mg tablets is updated" (N)
- An inactive medicine: the same page with the badge "Inactive" (N)
- Saved as inactive on 144: leave out "Staff can now choose it in an order." (N)
- A refused change of strength, form or pack size, and a repeated medicine: the box of 145 with the message under the field
- An old medicine without product name, dosage form or pack size: "—" in the list, "not added" on 147
- A user who may look but not change: no "+ Add medicine" and no "Edit medicine"
- "View stock" only with `inventory.view`
- An empty list, loading and server errors: as on the built pages

## Forms that choose a medicine

| Form | How |
| --- | --- |
| `OrderMedicineRows.vue` | selects for name, strength and form. The form shows the dosage form, or the unit when there is none, and the product name |
| `MedicineRows.vue` in GP requests | selects for name and strength. Adds the form and product name when two have the same strength |

Both load the whole list with `medicineService.all()`, and hide inactive medicines except those already on the record. Both use `productDetails()` in `medicines/labels.js` (MED-19). Without it, two products with the same name and strength would look the same.

## Built

- Routes: `medicines`, `medicines/new`, `medicines/:id`, `medicines/:id/edit`. `MedicineForm.vue` is the form of both add and edit
- "Counted in" shows only when the dosage form has several units, such as oral solution, or for "Other"
- The search also finds the RXWeb reference, and runs in the browser on the whole list
- The details say "Counted in" when the unit is not the usual one
