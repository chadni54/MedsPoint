# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027; check them again before relying on them.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md: snake_case JSON, upper-case error codes, MySQL with SQLite in tests.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No SRS and no wireframes | One table row with 8 fields | Ask the user if more exists. Until then, all rules are proposals | 1 Jan 2027: none given. Built from the row and this skill |
| A2 | The name of the module | The code and page say Medicines. The client says "Medicine / product" | Keep Medicines, and keep `is_active` for the status | 1 Jan 2027: as suggested |
| A3 | The order form shows "Form" from the unit | `FORMS` in `orders/labels.js` | Show the dosage form there once it exists, and the unit for medicines without one. Old orders keep the unit | 1 Jan 2027: as suggested |

## B. Gaps in the client's row

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | What is the difference between medicine name and product name? Is a product its own record under a medicine? **Settle this before the migration** | Medicine name is the generic name, product name the brand. One row for each product, in the one table. A second table would change the links of every other module | 1 Jan 2027: as suggested |
| B2 | Is the dosage form the same as the unit? **Settle this before the migration** | No. Keep the unit and add the form, from a fixed list: tablet, capsule, oral solution, inhaler, patch, suppository, injection, cream, ointment, drops, powder, other. Ask the pharmacist for the list, including gastro-resistant and modified-release forms, which are not interchangeable | 1 Jan 2027: as suggested. **A pharmacist has not checked the list of forms** |
| B3 | The form of the product ID | Made by Medspoint: MED-1001, as PT-1001 for patients. If the client already has product IDs, ask for examples | 1 Jan 2027: as suggested, from MED-1001 |
| B4 | RXWeb product reference: what does it look like, is it required, and is it unique? | Optional and unique, up to 50 characters, with no fixed form. Ask for a real example | 1 Jan 2027: as suggested. **No real example seen yet** |
| B5 | Does the RXWeb reference belong to a product or to one pack size? 28 and 56 tablets may be two products in RXWeb | One pack size for each row, as now. If RXWeb counts them apart, one reference for each medicine is not enough: ask before building | 1 Jan 2027: one reference for each medicine. **Still open** |
| B6 | Product status: only active and inactive, or also discontinued or out of stock? | Active and inactive. Out of stock is worked out by Inventory | 1 Jan 2027: as suggested |
| B7 | May the name or strength change once a medicine is used? It can now. Changing 20 mg to 40 mg turns the stock on the shelf into another medicine | Allow the name, for spelling. Refuse another strength once used, as for the unit. It was allowed before | 1 Jan 2027: as suggested. Another spelling is allowed |
| B8 | May the product name or dosage form change once a medicine is used? | Allowed now, so that staff can fill in and correct old medicines. Consider refusing a change of a form that is already set | |

## C. Questions for the client and pharmacist

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Who may manage the list? Now only Administrators | Keep `settings.manage` | |
| C2 | Is stock counted apart for each brand? Inventory C5 says one number for each medicine | With B1 as suggested, each product has its own stock. Tell the client, and update Inventory C5 | 1 Jan 2027: each product has its own stock. The client has not confirmed it |
| C3 | Do a brand and its generic count as the same medicine for a patient? For some medicines the brand must not be swapped. **Ask a pharmacist** | Same for the "added twice" check. Never swap one for the other automatically | 1 Jan 2027: built as suggested. **Ask a pharmacist** |
| C4 | Does the GP see the product name in the request? | No: name and strength, as now | 1 Jan 2027: as suggested |
| C5 | Is there a list to import from RXWeb? | Staff type the medicines. An import is a separate task | |
| C6 | Must changes to a medicine be kept with person and time? Nothing records them now | Not built. Ask before adding it | |
