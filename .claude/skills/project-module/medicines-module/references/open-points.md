# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027; check them again before relying on them.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md: snake_case JSON, upper-case error codes, MySQL with SQLite in tests.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No SRS and no wireframes | One table row with 8 fields | Ask the user if more exists. Until then, all rules are proposals | 1 Jan 2027: built from the row and this skill. Later that day the wireframes came (F16, 142 to 148). They win: see D. There is still no SRS |
| A2 | The name of the module | The code and page say Medicines. The client says "Medicine / product" | Keep Medicines, and keep `is_active` for the status | 1 Jan 2027: as suggested |
| A3 | The order form shows "Form" from the unit | `FORMS` in `orders/labels.js` | Show the dosage form there once it exists, and the unit for medicines without one. Old orders keep the unit | 1 Jan 2027: as suggested |

## B. Gaps in the client's row

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | What is the difference between medicine name and product name? Is a product its own record under a medicine? **Settle this before the migration** | Medicine name is the generic name, product name the brand. One row for each product, in the one table. A second table would change the links of every other module | 1 Jan 2027: as suggested. **The wireframes differ: see D2** |
| B2 | Is the dosage form the same as the unit? **Settle this before the migration** | No. Keep the unit and add the form, from a fixed list: tablet, capsule, oral solution, inhaler, patch, suppository, injection, cream, ointment, drops, powder, other. Ask the pharmacist for the list, including gastro-resistant and modified-release forms, which are not interchangeable | 1 Jan 2027: as suggested. **A pharmacist has not checked the list of forms** |
| B3 | The form of the product ID | Made by Medspoint: MED-1001, as PT-1001 for patients. If the client already has product IDs, ask for examples | 1 Jan 2027: as suggested, from MED-1001. **The wireframes differ: see D1** |
| B4 | RXWeb product reference: what does it look like, is it required, and is it unique? | Optional and unique, up to 50 characters, with no fixed form. Ask for a real example | 1 Jan 2027: as suggested. The wireframes show it optional, "RX-PRD-2201" |
| B5 | Does the RXWeb reference belong to a product or to one pack size? 28 and 56 tablets may be two products in RXWeb | One pack size for each row, as now. If RXWeb counts them apart, one reference for each medicine is not enough: ask before building | 1 Jan 2027: one reference for each medicine. **Still open** |
| B6 | Product status: only active and inactive, or also discontinued or out of stock? | Active and inactive. Out of stock is worked out by Inventory | 1 Jan 2027: as suggested. The wireframes show the same |
| B7 | May the name or strength change once a medicine is used? It can now. Changing 20 mg to 40 mg turns the stock on the shelf into another medicine | Allow the name, for spelling. Refuse another strength once used, as for the unit. It was allowed before | 1 Jan 2027: as suggested. Another spelling is allowed |
| B8 | May the product name or dosage form change once a medicine is used? | Allowed now, so that staff can fill in and correct old medicines. Consider refusing a change of a form that is already set | |

## C. Questions for the client and pharmacist

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Who may manage the list? Now only Administrators. The wireframes show pharmacy staff adding and editing | Add `medicines.view` and `medicines.manage` for Administrators and pharmacy staff, and move the page from `settings/medicines` to `medicines` | 1 Jan 2027: as suggested, built. The client has not confirmed it |
| C2 | Is stock counted apart for each brand? Inventory C5 says one number for each medicine | With B1 as suggested, each product has its own stock. Tell the client, and update Inventory C5 | 1 Jan 2027: each product has its own stock. The client has not confirmed it |
| C3 | Do a brand and its generic count as the same medicine for a patient? For some medicines the brand must not be swapped. **Ask a pharmacist** | Same for the "added twice" check. Never swap one for the other automatically | 1 Jan 2027: built as suggested. **Ask a pharmacist** |
| C4 | Does the GP see the product name in the request? | No: name and strength, as now | 1 Jan 2027: as suggested |
| C5 | Is there a list to import from RXWeb? | Staff type the medicines. An import is a separate task | |
| C6 | Must changes to a medicine be kept with person and time? Nothing records them now | Not built. Ask before adding it | |

## D. Wireframes against what is built

Found on 1 January 2027, when the wireframes came after the module was built. The user agreed with all suggestions, and they are built. "Built" in these rows means before that.

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| D1 | The product ID is MD-3001 in the wireframes and MED-1001 in the code. MED-07 says that an ID never changes | If no real medicines exist yet, change the prefix to MD and start at 3001, once, in a migration. If staff already use the IDs, keep MED | 1 Jan 2027: as suggested. MED-1001 became MD-3001, so each number went up by 2000 |
| D2 | The product name is required on 144, "Name on the pack", such as "Atorvastatin 20 mg tablets". Built: optional, and only the brand | Follow the wireframes: required for new medicines. A brand fits too, "Losec 20 mg capsules". Show old medicines without one by name and strength. Change `fullLabel()` and `productDetails()`, which would say the strength and form twice | 1 Jan 2027: as suggested |
| D3 | The form has no unit. Orders count tablets and ml, and stock is saved in the unit | Keep the unit. Choose it from the dosage form, and show the field only when a form has more than one unit, such as oral solution (ml, sachets), powder, injection and cream, or "Other" | 1 Jan 2027: as suggested. The field is called "Counted in" |
| D4 | The strength is required on 144. Some medicines have none, such as some creams | Required, as drawn. Staff type "None" only if the pharmacist agrees, because the strength is sent to the GP. Ask the pharmacist | 1 Jan 2027: as suggested: required. **Ask the pharmacist about medicines without a strength** |
| D5 | The dm+d code: every medicine in the NHS dictionary has several codes (VTM, VMP, VMPP, AMP, AMPP). Which one do staff copy? | The one of the branded pack (AMPP), because a row here is one product in one pack size. Ask the client. If staff copy a generic code (VMP, VMPP), several brands share it: then it must not be unique (MED-27). Check only that it has 6 to 18 digits | 1 Jan 2027: as suggested: unique. **Ask the client which code staff copy** |
| D6 | May the pack size change? Inventory shows boxes, so 3360 tablets in packs of 28 are 120 boxes, and in packs of 56 only 60 | Refuse it while the medicine has stock. Filling in an empty one is allowed. Another pack size is then another medicine, so add the pack size to `unique_key`. Without that, the second one is refused as a repeat. See B5 | 1 Jan 2027: as suggested |
| D7 | "RXWeb" and "RX-PRD-2201" are on 144, but the search text of 142 leaves the RXWeb reference out | Let the search find it too | 1 Jan 2027: as suggested |
| D8 | The built list has the stock as a column. 142 has none, and 147 has "View stock" | As drawn | 1 Jan 2027: as suggested |
