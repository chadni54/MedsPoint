# Requirements

The PAC IDs were made for this skill.

Basis: **W** in the wireframes. **O** from the Orders module. **N** proposed here and needs approval.

## Contents

- Permissions
- Statuses and tabs
- Form fields
- Requirements
- Messages
- Acceptance tests

## Permissions

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `packages.view` (new, N) | List and package page | yes | yes | yes | never |
| `orders.dispense` (exists) | Pack an order | yes | yes | no | never |

`orders.dispense` is already described as "Dispense and pack orders". Do not add a second code for packing. The dispatcher is open point C3.

## Statuses and tabs

Worked out from the order, never saved.

| Shown as | Order | Tab | Action in the list |
| --- | --- | --- | --- |
| To pack | `dispensing`, with `dispensed_at` | To pack | Pack order (filled) |
| Ready | `packed`, without an open delivery request | Ready | Create delivery request (outline) |
| Ready | `packed`, with an open delivery request | Ready | View (outline) |
| Out for delivery | `out_for_delivery` | Out for delivery | View |
| Failed (N, B3) | `failed` | Out for delivery | View |
| Delivered | `delivered` | Delivered | View |

An order that is received, or still being checked, is not on this page.

## Form fields

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Patient | | shown only: name and patient ID | |
| Prescription reference | | shown only: the RXWeb order reference, such as RX-ORD-7805 | |
| Medicines in the package | yes | every medicine of the order is ticked | Put every medicine in the package, or go back to the order. |
| Barcode number | yes | 4 to 50 letters, digits or hyphens (N). Spaces around it are removed, letters become capitals (N) | Scan or type the barcode number. |
| Barcode, already used | | unique over all packages (N) | This barcode is already on package PK-2011. Scan a new one. |

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| PAC-01 | The list shows package ID, order ID, patient, delivery request, status, ready date and time, and one action | W, 71 |
| PAC-02 | Tabs All, To pack, Ready, Out for delivery and Delivered, each with its count. They add up to All | W, 71 |
| PAC-03 | A dispensed order that is not packed is listed as To pack, with a dash for the package ID, delivery request and ready time | W, 71 |
| PAC-04 | Search by package ID, order ID or patient | W, 71 |
| PAC-05 | A search for a whole barcode finds its package | N, C4 |
| PAC-06 | Filter by status and by date. The date starts on Last 30 days | W, 71 |
| PAC-07 | The date filter applies only to delivered packages, so unfinished work never disappears | N, as orders B23 |
| PAC-08 | To pack comes first, then the newest package. The To pack tab is oldest first | W, 71; the tab N |
| PAC-09 | 25 rows on a page, loaded by the server | N |
| PAC-10 | Nothing found shows a message with Clear filters | W, 75 |

**Pack order**

| ID | Requirement | Basis |
| --- | --- | --- |
| PAC-11 | The form opens from the list, and from Pack order on the order page | W, 71; 68 |
| PAC-12 | It shows the patient, prescription reference, and each medicine with its quantity | W, 72 |
| PAC-13 | Staff tick each medicine as they put it in. The boxes start empty | W, 73; empty at the start N, B4 |
| PAC-14 | Staff scan or type the barcode number | W, 72 |
| PAC-15 | The package is refused while a medicine is unticked or the barcode is missing. All errors show at once | W, 73 |
| PAC-16 | A barcode can be used for one package only | N |
| PAC-17 | Only an order with finished dispensing can be packed, and only once | O, OR-42 |
| PAC-18 | The server gives the package ID, such as PK-1001. It never changes and is never used again | W; first number N |
| PAC-19 | The package saves who packed it and when. That is "ready on" | W, 74 |
| PAC-20 | In the same transaction the order becomes Packed, with its event | W, F6; OR-42 |

**Package page**

| ID | Requirement | Basis |
| --- | --- | --- |
| PAC-21 | It shows the ID, status, patient, order, barcode, delivery request, medicines and progress | W, 74 |
| PAC-22 | Without an open delivery request, a ready package offers Create delivery request | W, 74 |
| PAC-23 | With one, it shows the request ID as a link | N, from 71 |
| PAC-24 | After packing, staff come to this page with a message that names the next step | W, 74 |

**Access**

| ID | Requirement | Basis |
| --- | --- | --- |
| PAC-25 | The server checks the permission on each endpoint. Riders are refused | O |
| PAC-26 | The NHS number is masked without `patients.view_nhs_number` | O, PAT-45 |
| PAC-27 | Packages are never deleted | N |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Packed | Package PK-2012 is ready / Next: create the delivery request. | W |
| Errors, box | The package is not ready / Correct the marked details, then mark the package ready. | W |
| Medicine missing | Put every medicine in the package, or go back to the order. | W |
| Barcode missing | Scan or type the barcode number. | W |
| Barcode in a wrong form | Check the barcode number. Use 4 to 50 letters, digits or hyphens. | N |
| Barcode used | This barcode is already on package PK-2011. Scan a new one. | N |
| Hint beside the barcode | Attach the barcode to the package, then scan or type the number. | W |
| Dispensing not finished | Finish dispensing before you pack this order. | O |
| Already packed | This order is already packed: PK-2012. | N |
| Nothing found | No packages found / Check the package ID or order ID, or clear the filters. | W |
| Empty page | No packages yet / Orders show here when dispensing is finished. | N |

## Acceptance tests

| Do this | Expect | PAC |
| --- | --- | --- |
| Finish dispensing an order | It is in To pack, with no package ID | 03 |
| Open All with an order that is still being checked | It is not in the list | 03 |
| Pack with all medicines and a new barcode | One package with the next number, the order is Packed, one `packed` event, and the stock is the same | 18, 19, 20 |
| Pack with one medicine unticked and no barcode | Both errors. No package, the order is not Packed | 15 |
| Send the same medicine ID twice in place of the missing one | Refused | 15 |
| Send a medicine ID of another order | Refused | 15 |
| Use a barcode of another package, also in small letters | Refused, and the message names the package. No gap in the numbers | 16, 18 |
| Save two orders with one barcode at the same moment, on MySQL | One is saved, the other gets the barcode message | 16 |
| Pack one order twice at the same moment, on MySQL | One package | 17 |
| Barcode `0078050` | Saved with its zeros | 14 |
| Pack an order that is received, or being checked | 409 | 17 |
| `POST /orders/{order}/pack` | 404 | 20 |
| Count the tabs with one order in each status, also failed | They add up to All | 02 |
| A package that has been ready for 40 days | Still shown with Last 30 days | 07 |
| A package delivered 40 days ago | Hidden with Last 30 days | 07 |
| Create a delivery request, then cancel it | The list shows its ID, then a dash and Create delivery request | 01, 22 |
| PK-10000 and PK-9999 | Sorted by number | 08 |
| Search by patient name | Found. The name is not in the URL | 04 |
| A list of 25 rows | The number of queries does not grow with the rows | 09 |
| Package page as dispatcher | Only the last 4 digits of the NHS number | 26 |
| Pack as dispatcher | 403 | 25 |
| Each endpoint as rider | 403 | 25 |
