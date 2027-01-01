# Requirements

From one row of the client's feature table, given in chat on 1 January 2027: "Medicine / product management", "Manage medicines & products", and a list of fields. The MED IDs were made for this skill.

Basis: **B** in the client's row. **C** already true in the code. **N** proposed here and needs approval. **B/N** the field is in the row, but its rule is not.

## Fields

| Field in the row | Column | Required | Rules | State |
| --- | --- | --- | --- | --- |
| Product ID | `product_code` (N) | made by the server | such as MED-1001 (open point B3). Unique, never changes | built |
| RXWeb product reference | `rxweb_product_ref` (N) | no (open point B4) | up to 50 characters, trimmed, in capitals, unique when filled | built |
| Medicine name | `name` | yes | up to 150 characters | built |
| Product name | `product_name` (N) | no | up to 150 characters. The brand, such as Losec for omeprazole (open point B1) | built |
| Strength | `strength` | no | up to 50 characters. Some inhalers have none | built |
| Dosage form | `dosage_form` (N) | yes for a new medicine | from a fixed list (open point B2) | built |
| Pack size | `pack_size` | no | whole number, 1 to 10000, in the unit | built |
| Product status | `is_active` | no, active at first | active or inactive | built |

The code also has `unit`, which is not in the row but is needed: all quantities count it.

## Permissions

| Action | Permission | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| Open the Medicines page, add, edit, change the status | `settings.manage` | yes | no | no | never |
| Read the list for a form | `gp_requests.view`, `orders.edit` or `settings.manage` | yes | by permission | by permission | never |

Whether pharmacy staff may manage the list is open point C1.

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| MED-01 | The list shows every medicine with the fields above, its unit and its stock | B/N |
| MED-02 | Search by medicine name | C |
| MED-03 | Search also finds product name, product ID and RXWeb product reference | N |
| MED-04 | Filter by status | N |
| MED-05 | The stock is a link to Inventory for people with `inventory.view`. It cannot be changed here | C |

**Add and edit**

| ID | Requirement | Basis |
| --- | --- | --- |
| MED-06 | Staff add a medicine with the fields above | B |
| MED-07 | The server gives each medicine a product ID. Existing medicines get one in the migration | B/N |
| MED-08 | An RXWeb product reference belongs to one medicine only | N |
| MED-09 | The same medicine cannot be added twice, whatever the letter case and spaces | C |
| MED-10 | Two medicines that differ only in product name or dosage form are allowed | N |
| MED-11 | Staff edit a medicine. Requests, orders and reminders that exist keep the old words | C |
| MED-12 | The unit and strength cannot change once the medicine has stock, an order or a GP request. Another spelling of the strength may | C, INV-20; strength N |
| MED-13 | The dosage form fits the unit: a tablet is not counted in ml | N |
| MED-14 | All field errors are shown at once | C |

**Status**

| ID | Requirement | Basis |
| --- | --- | --- |
| MED-15 | An inactive medicine cannot be chosen on a new request or order. Reminders follow the orders, so they still name it | C |
| MED-16 | Records that already have it keep it, and can still be edited | C |
| MED-17 | Medicines are never deleted | C |

**Access and other modules**

| ID | Requirement | Basis |
| --- | --- | --- |
| MED-18 | The server checks the permission on each endpoint. Riders are refused | C |
| MED-19 | Where two products have the same name, strength and form, the forms also show the product name | N |
| MED-20 | A brand and its generic count as the same medicine for one patient, on GP requests and reminders. One order may have both, as with tablets and capsules | N, pharmacist (C3) |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| No name | Enter the medicine name. | C |
| Name too long | Use 150 characters or fewer. | C |
| No unit | Select the unit. | C |
| Wrong pack size | Enter a whole number from 1 to 10000, or leave it empty. | C |
| Same medicine | This medicine is already in the list. | C |
| Unit change refused | The unit cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead. | C |
| No dosage form | Select the dosage form. | N |
| Form does not fit the unit | Select a unit that fits the dosage form. | N |
| Reference used | This RXWeb reference is already used for Omeprazole 20 mg (MED-1001). | N |
| Same medicine, without a dosage form | This medicine is already in the list without a dosage form. Edit that one instead. | N |
| Strength change refused | The strength cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead. | N |

## Acceptance tests

Tests are in `MedicineTest.php`, `EnterOrderTest.php` and `CreateAndEditTest.php`.

| Do this | Expect | MED |
| --- | --- | --- |
| Add " Omeprazole ", "20  mg" | Saved as "Omeprazole", "20 mg" | 06 |
| Add "ramipril 5mg" tablets when "Ramipril 5 mg" tablets exists | Refused on `name` | 09 |
| The same as capsules | Added | 10 |
| The same with another product name | Added, with its own product ID and stock | 07, 10 |
| Send `product_code` when adding or editing | Ignored | 07 |
| A refused add, then a correct one | No gap in the product IDs | 07 |
| Run the migration with existing medicines | Each has a product ID. New fields are empty. No stock, order or request changed | 07 |
| Two medicines without an RXWeb reference | Both saved | 08 |
| A reference that another medicine has, in small letters | Refused on `rxweb_product_ref`, not on `name` | 08 |
| Save a medicine again with its own reference | Allowed | 08 |
| Empty the reference | Saved as null | 08 |
| Rename a medicine with an order | The order keeps the old name | 11 |
| PATCH only `is_active` | All other fields stay | 11 |
| Change tablets to packs with stock | Refused on `unit` | 12 |
| Dosage form tablet with unit ml | Refused | 13 |
| Choose an inactive medicine on a new order | Refused | 15 |
| Edit an order that already has it | Allowed | 16 |
| Omeprazole 20 mg with product name Losec, and Omeprazole 20 mg without one, on one GP request | Refused as added twice | 20 |
| List as a user with only `orders.edit`, then add | 200, then 403 | 18 |
| Each endpoint as rider | 403 | 18 |
