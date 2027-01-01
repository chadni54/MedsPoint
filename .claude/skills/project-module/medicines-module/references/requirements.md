# Requirements

From the wireframes of 1 January 2027 (F16, screens 142 to 148), and the older row of the client's feature table: "Medicine / product management", "Manage medicines & products". The MED IDs were made for this skill. MED-21 and later came with the wireframes.

Basis: **W** in the wireframes. **B** in the client's row. **C** already true in the code. **N** proposed here and needs approval.

State: everything is built.

## Fields

| Field | Column | Required | Rules | State |
| --- | --- | --- | --- | --- |
| Product ID | `product_code` | made by the server | MD-3001. Unique, never changes | built |
| Medicine name | `name` | yes | up to 150 characters. "Atorvastatin" | built |
| Product name | `product_name` | W: yes | up to 150 characters. the name on the pack, "Atorvastatin 20 mg tablets" | built |
| Strength | `strength` | W: yes | up to 50 characters | built |
| Dosage form | `dosage_form` | yes | from the fixed list in `DosageForm` | built |
| Pack size | `pack_size` | W: yes | whole number, 1 to 10000, in the unit. Inventory needs it to count boxes | built |
| RXWeb product reference | `rxweb_product_ref` | no | up to 50 characters, in capitals, unique when filled. W example: RX-PRD-2201 | built |
| dm+d code | `dmd_code` (N) | no | digits only, 6 to 18, unique when filled (N) | built |
| Product status | `is_active` | yes, active at first | Active or Inactive | built |
| Added by, added on | `created_by` (N), `created_at` | set by the server | only the date for medicines from before | built |

The code also has `unit`, which the wireframes do not show. It is still needed, because orders count tablets and ml (D3). The form asks for it only when the dosage form can be counted in more than one way.

Required counts for a new medicine, and for each field that is sent when editing. Old medicines without a product name or pack size must still be able to change their status.

## Permissions

| Action | Permission | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| Open the Medicines pages | `medicines.view` | yes | yes | no | never |
| Add, edit, change the status | `medicines.manage` | yes | yes | no | never |
| Read the list for a form | gate `choose-medicines`: `medicines.view`, `orders.edit` or `gp_requests.view` | yes | by permission | by permission | never |

The wireframes show Ella Brooks, "Pharmacy staff", adding and editing. The client has not confirmed it (C1).

## Requirements

**List**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| MED-01 | The list shows product ID, medicine name, product name, strength, dosage form, pack size and status | W | built |
| MED-02 | Search by medicine name or product name | W/N | built |
| MED-03 | Search also finds product ID and dm+d code. Keep finding the RXWeb reference (N) | W | built |
| MED-04 | Filter by status | W | built |
| MED-05 | The stock is not in the list. "View stock" on the details opens Inventory. It cannot be changed here | W | built |
| MED-21 | Filter by dosage form | W | built |
| MED-22 | The number below the list: "6 of 24" | W | built |
| MED-23 | Nothing found: the box with "Clear filters", which also empties the search | W | built |

**Add, details and edit**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| MED-06 | Staff add a medicine with the fields above, on its own page | W | built |
| MED-07 | The server gives each medicine a product ID | W | built |
| MED-08 | An RXWeb product reference belongs to one medicine only | N | built |
| MED-09 | The same medicine cannot be added twice, whatever the letter case and spaces | C | built |
| MED-10 | Two medicines that differ only in product name or dosage form are allowed. Also in pack size | N | built |
| MED-11 | Staff edit a medicine. Requests, orders and reminders that exist keep the old words | C | built |
| MED-12 | The unit and strength cannot change once the medicine has stock, an order or a GP request. Another spelling of the strength may | C, INV-20 | built |
| MED-13 | The dosage form fits the unit: a tablet is not counted in ml | N | built |
| MED-14 | All field errors are shown at once, with the box at the top. Nothing is saved | W | built |
| MED-24 | A page for one medicine, with details and references | W | built |
| MED-25 | It shows who added the medicine and when | W | built |
| MED-26 | After adding, the same page confirms it | W | built |
| MED-27 | A dm+d code belongs to one medicine only | N, D5 | built |
| MED-28 | The pack size cannot change while the medicine has stock. The number of boxes would change with it | N, D6 | built |

**Status**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| MED-15 | An inactive medicine cannot be chosen on a new request or order. Reminders follow the orders, so they still name it | W | built |
| MED-16 | Records that already have it keep it, and can still be edited | C | built |
| MED-17 | Medicines are never deleted | C | built |

**Access and other modules**

| ID | Requirement | Basis | State |
| --- | --- | --- | --- |
| MED-18 | The server checks the permission on each endpoint. Riders are refused | C | built |
| MED-19 | Where two products have the same name, strength and form, the forms also show the product name | N | built |
| MED-20 | A brand and its generic count as the same medicine for one patient, on GP requests and reminders. One order may have both, as with tablets and capsules | N, pharmacist (C3) | built |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Box at the top of the form | The medicine is not saved / Complete the marked fields. | W |
| No name | Enter the medicine name. | W |
| No product name | Enter the product name. | W |
| No strength | Enter the strength. | W |
| Added | Atorvastatin 20 mg tablets is added / Staff can now choose it in an order. | W |
| Nothing found | No medicines found / Check the spelling, or add the medicine. | W |
| No dosage form | Select the dosage form. | N |
| Wrong pack size | Enter a whole number from 1 to 10000. | N |
| Name too long | Use 150 characters or fewer. | C |
| No unit | Select the unit. | C |
| Form does not fit the unit | Select a unit that fits the dosage form. | N |
| Same medicine | This medicine is already in the list. | C |
| Same medicine, with missing details | This medicine is already in the list as MD-3001, but its details are not complete. Edit that one instead. | N |
| Reference used | This RXWeb reference is already used for Omeprazole 20 mg (MD-3001). | N |
| dm+d code used | This dm+d code is already used for Omeprazole 20 mg (MD-3001). | N |
| Wrong dm+d code | Enter the dm+d code with digits only, 6 to 18 of them. | N |
| Unit change refused | The unit cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead. | C |
| Strength change refused | The strength cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead. | N |
| Pack size change refused | The pack size cannot change because this medicine has stock. Add a new medicine instead. | N |

## Acceptance tests

Tests are in `MedicineTest.php`, `EnterOrderTest.php` and `CreateAndEditTest.php`.

| Do this | Expect | MED |
| --- | --- | --- |
| Add " Omeprazole ", "20  mg" | Saved as "Omeprazole", "20 mg" | 06 |
| Add with name, product name and strength empty | Three errors together, nothing saved | 14 |
| Add without a pack size | Refused | 06 |
| PATCH only `is_active` of an old medicine without product name and pack size | Saved | 15 |
| Add "ramipril 5mg" tablets when "Ramipril 5 mg" tablets with the same product name exists | Refused on `name` | 09 |
| The same as capsules | Added | 10 |
| The same with another product name | Added, with its own product ID and stock | 07, 10 |
| Send `product_code` or `created_by` when adding or editing | Ignored | 07, 25 |
| A refused add, then a correct one | No gap in the product IDs | 07 |
| Two medicines without an RXWeb reference and dm+d code | Both saved | 08, 27 |
| A reference that another medicine has, in small letters | Refused on `rxweb_product_ref`, not on `name` | 08 |
| A dm+d code that another medicine has | Refused on `dmd_code`, not on `name` | 27 |
| Save a medicine again with its own reference and code | Allowed | 08, 27 |
| Empty the reference | Saved as null | 08 |
| Search for a product ID, a dm+d code, a product name | Found | 02, 03 |
| Dosage form Capsule and Status Inactive together | Only rows that fit both | 04, 21 |
| Open a medicine after adding it | Its details, added by the signed-in person on the UK date | 24, 25 |
| Open a medicine from before | No name, no error | 25 |
| Rename a medicine with an order | The order keeps the old name | 11 |
| PATCH only `is_active` | All other fields stay | 11 |
| Change tablets to packs with stock | Refused on `unit` | 12 |
| Change the pack size from 28 to 56 with stock | Refused on `pack_size` | 28 |
| Fill in an empty pack size with stock | Allowed | 28 |
| Add the same medicine with pack size 56 when 28 exists | Added | 10, 28 |
| Dosage form tablet with unit ml | Refused | 13 |
| Choose an inactive medicine on a new order | Refused | 15 |
| Edit an order that already has it | Allowed | 16 |
| Omeprazole 20 mg with two product names, on one GP request | Refused as added twice | 20 |
| Add and edit as pharmacy staff | Allowed | 18 |
| List as a user with only `orders.edit`, then add | 200, then 403 | 18 |
| Each endpoint as rider | 403 | 18 |
