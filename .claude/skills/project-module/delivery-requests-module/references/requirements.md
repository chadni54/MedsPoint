# Requirements

The DEL IDs were made for this skill.

Basis: **V** in the newest wireframes, "Packages and delivery requests". **C** in the client's feature table. **W** in the older wireframes. **P** elsewhere in the MVP proposal. **M** needed by another built module or its SRS. **N** proposed here and needs approval.

## Contents

- The client's fields
- Permissions
- Statuses
- Form fields
- Requirements
- Messages
- Acceptance tests

## The client's fields

| Feature | Field in the table | Here |
| --- | --- | --- |
| Create delivery request | Customer | the patient. A patient and a customer are one record |
| | Delivery date | `delivery_date` |
| | Delivery type (Special / Normal) | `delivery_type` (open point B1) |
| | Delivery notes | `note`, "Note for the rider" |
| Manage delivery requests | Request ID | `request_code`, such as DR-1001 |
| | Customer details | patient name and code. Contact number and address on the details page |
| | Created date | `created_at` |
| | Delivery date | `delivery_date` |
| | Request status | `status` |

The wireframes add the order, the address, the neighbour, the NHS number, the prescription reference and the package. The table does not have them.

## Permissions

All codes are proposed (N).

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `deliveries.view` | List and details | yes | yes | yes | never |
| `deliveries.edit` | Create, edit and cancel | yes | yes | yes | never |

The proposal gives pharmacy staff and dispatchers the same work here. Who may cancel is open point C6.

## Statuses

Decided in open point B2: the words of screen 16, which match the order statuses already built.

| Code | Shown as | Meaning | Open | Set by |
| --- | --- | --- | --- | --- |
| `scheduled` | Scheduled | Created, no rider yet | yes | this module |
| `rider_assigned` | Rider assigned | A rider has it on a list | yes | Riders, later |
| `out_for_delivery` | Out for delivery | The rider has left with it | yes | rider app, later |
| `delivered` | Delivered | Handed to the patient | no | rider app, later |
| `delivered_to_neighbour` | Delivered to neighbour | Handed to the neighbour | no | rider app, later |
| `failed` | Failed | Not delivered, with a reason | no | rider app, later |
| `returned` | Returned to pharmacy | The package is back | no | Returns, later |
| `cancelled` | Cancelled | Stopped by staff before a rider left (N) | no | this module |

"Order received", "Dispensing" and "Packed" in the line on screen 16 are statuses of the order, not of the request.

Allowed changes now: `scheduled` to `cancelled`. The later modules add the others. How "Rescheduled" works is open point B5.

## Form fields

| Field | Required | Rules | Message |
| --- | --- | --- | --- |
| Patient | yes | active. Read-only when opened from a patient | Select a patient. |
| Contact number | | shown only, from the patient | |
| Order | yes | of this patient, Packed or Failed, without an open request | Select an order. |
| Delivery address | yes | an active address of the patient. The primary one is selected first | Select a delivery address. |
| Delivery type | yes | Normal is selected first | Select the delivery type. |
| Delivery date | yes | a real date, from today (N), at most 60 days ahead (N) | Enter a delivery date. |
| Neighbour name | no | up to 120 characters. Required with a door number (N) | Enter the neighbour's name. |
| Neighbour door number | no | up to 20 characters. Text, such as 14B. Required with a name (N) | Enter the door number. |
| Note for the rider | no | up to 250 characters, as on the patient. No NHS number (N) | Use 250 characters or fewer. |

**Delivery date for each type**

- Normal, "3 to 4 days": propose today + 4 days (N). Staff can change it. Weekends and bank holidays are open point B4.
- Same day, "Delivered today": today, set by the server. The field is read-only.

## Requirements

**List**

| ID | Requirement | Basis |
| --- | --- | --- |
| DEL-01 | The list shows request ID, patient name and code, created date, delivery date and status | C |
| DEL-02 | It also shows the order, delivery type and rider. Without a rider: "Not assigned" | W, screen 16 |
| DEL-03 | Search by request ID, order ID, patient name, patient code or phone number | N |
| DEL-04 | Filter by status, delivery type and delivery date | N |
| DEL-05 | Open requests come first, by delivery date with the oldest first. Then the closed ones, newest first. **Replaced by DEL-39** | N |
| DEL-06 | An open request whose delivery date has passed shows a mark with text. Nothing changes by itself | N |
| DEL-07 | 25 requests on a page, loaded by the server | N |

**Create**

| ID | Requirement | Basis |
| --- | --- | --- |
| DEL-08 | Staff create a request with customer, delivery date, delivery type and note | C |
| DEL-09 | The request belongs to one order of the patient. The form shows its ID, date and medicines | W, 33 |
| DEL-10 | Only an order that is Packed, or whose delivery failed, can be chosen | W, 33 and F3; B3 |
| DEL-11 | One order has at most one open request | N |
| DEL-12 | Staff choose one of the patient's addresses. Without one, the request is blocked. **Changed by DEL-41 and 42** | W, old 33 and 34 |
| DEL-13 | The address, postcode and note are copied. Later changes to the patient do not alter them | M, PAT-34 and 52 |
| DEL-14 | The note starts with the patient's delivery note | W, 33; PAT-52 |
| DEL-15 | Staff can enter a neighbour, with a name and door number | W, 33 |
| DEL-16 | A same-day request always gets today's date | W, 33 |
| DEL-17 | If the patient has an open delivery, the form warns with its ID, status and rider, and still allows another | W, 33 |
| DEL-18 | An inactive patient is refused. A linked record saves on its main record | M, PAT-39 and 47 |
| DEL-19 | The server gives the request ID, such as DR-1001. It never changes and is never used again | W; first number N |
| DEL-20 | A new request is Scheduled | W, 35 |
| DEL-21 | All field errors are shown at once | N, as other forms |
| DEL-22 | The form opens from the Delivery requests page, the patient record, the patient's actions menu and a packed order | W, 09, 14 and 68; the page N |

**View, edit and cancel**

| ID | Requirement | Basis |
| --- | --- | --- |
| DEL-23 | The details page shows all fields, the patient with contact number, the order, who created it and the history | N |
| DEL-24 | While Scheduled, staff edit the address, type, date, neighbour and note. The patient and order cannot change | N |
| DEL-25 | While Scheduled, staff cancel a request, with a reason. The order stays Packed and can get a new request | N, B7 |
| DEL-26 | Saving is refused if someone else changed the request in the meantime | N, as orders |
| DEL-27 | Every change is saved with person and time | P, 4.4 |
| DEL-28 | Requests and their history are never deleted | N |

**Patient record and order page**

| ID | Requirement | Basis |
| --- | --- | --- |
| DEL-29 | The Deliveries tab lists the patient's requests, with those of linked records | W, 16; PAT-47 |
| DEL-30 | The Current delivery card shows ID, type, date, status since when, rider and note, or "None" | W, 16 |
| DEL-31 | With several open requests, the card shows the one furthest along, then the earliest date, and says how many more there are | N, B8 |
| DEL-32 | Marking a patient inactive warns about an open delivery with its ID. The delivery continues | M, PAT-36 and 39 |
| DEL-33 | A packed order without an open request offers "Create delivery request". With a request it offers "View delivery" | W, 69; N for packed |

**Access and privacy**

| ID | Requirement | Basis |
| --- | --- | --- |
| DEL-34 | The server checks the permission on each endpoint. Riders are refused | N, as orders |
| DEL-35 | The form says that riders see the name, address, neighbour and note, and not to write medicine details | W, 33 |
| DEL-36 | The NHS number is refused in the note. The list and the rider never get it. **DEL-45 shows it on the form and details page** | N |

**Later, with other modules**

| ID | Requirement | Basis |
| --- | --- | --- |
| DEL-37 | The patient gets a "Delivery booked" message with a link to change the date, neighbour or note | V, 35 |

**From the new wireframes.** All are built except DEL-49

| ID | Requirement | Basis |
| --- | --- | --- |
| DEL-38 | Tabs All, Scheduled, Rider assigned, Out for delivery, Delivered and Failed, each with its count | V, 76 |
| DEL-39 | The list shows the newest request first | V, 76; B10 |
| DEL-40 | The form shows six details: patient name, NHS number, contact number, prescription reference, delivery address and postcode. All are required | V, 78, 33 |
| DEL-41 | They are already filled from the order and the patient. Staff can change the address and postcode for this request (N, B9) | V, 34 and 78 |
| DEL-42 | Without an address, staff enter the address and postcode on the form. Until then, Create request is disabled | V, 34 |
| DEL-43 | The details page shows Progress: Order received, Packed, Scheduled, Rider assigned, Out for delivery, Delivered | V, 79 |
| DEL-44 | It shows the package ID, prescription reference and ready time, with View package | V, 79 |
| DEL-45 | The form and details page show the NHS number, masked without `patients.view_nhs_number` | V, 78 and 79; masking PAT-45 |
| DEL-46 | Edit shows the same form, for the address, type, date, neighbour and note, before a rider is assigned | V, 80 |
| DEL-47 | Nothing found shows the message of screen 77 with Clear filters | V, 77 |
| DEL-48 | A request comes from one order with a ready package | V, F7 and 76 |
| DEL-49 | Staff select several Scheduled requests and assign one rider to all | V, 76a. Waits for Riders |

## Messages

| Case | Text | Basis |
| --- | --- | --- |
| Created | Delivery request DR-3113 created and scheduled for 28/12/2026 | W |
| Created, second line | The patient gets a "Delivery booked" message with a link to change the date, choose a neighbour or add a note. **Only when messages are really sent** | W |
| Open delivery, box | This patient already has an active delivery / DR-3101 · Out for delivery · Sam Carter. Create another only if a separate delivery is needed. | W |
| No address, box | No address: delivery request blocked / Copy the address and postcode from RXWeb, then create the request. | V |
| No address, fields | Add the delivery address. / Add the postcode. | V |
| Created from an order or package, second line | Next: assign a rider. **Only when riders can be assigned** | V |
| Nothing found | No delivery requests found / Check the request ID or order ID, or clear the filters. | V |
| Hint under the note | Riders see the name, address, neighbour and this note. Do not write medicine details here. | W |
| No order | No order yet | W |
| Orders, but none packed | No order is packed yet. | N |
| Order has an open request | This order already has an open delivery request: DR-3101. | N |
| Order is not packed | Pack this order before you create a delivery request. | N |
| Date in the past | Enter today or a later date. | N |
| Too far ahead | Enter a date within 60 days. | N |
| NHS number in the note | Remove the NHS number. Riders see this. | N |
| Saved | Delivery request DR-3113 saved | N |
| Cancel, confirm box | Cancel DR-3113? / The order stays packed, and you can create a new request for it. | N |
| No cancel reason | Enter a reason. | N |
| Cancelled | Delivery request DR-3113 cancelled | N |
| No longer Scheduled | This is not possible any more. The delivery is now: Out for delivery. | N |
| Changed by someone else | This delivery request was changed by someone else. Reload the page to see the latest details. | N |

## Acceptance tests

| Do this | Expect | DEL |
| --- | --- | --- |
| Create with a packed order | Scheduled, with the next DR number and a `created` event. The order is still Packed | 08, 19, 20, 27 |
| Create for an order that is received or dispensing | Refused on `order_id` | 10 |
| Create for an order of another patient | Refused, with no hint that the order exists | 09 |
| Create for an order of a linked record | Saved on the main record | 18 |
| Create twice for one order | The second is refused with the first one's ID. No gap in the numbers | 11, 19 |
| The same, at the same moment, on MySQL | One is saved | 11 |
| Create again after the first is cancelled or failed | Saved with a new number | 11, 25 |
| Create for a second packed order of the patient | Saved. The form showed the warning | 17 |
| Create for a patient without an address | Refused on `patient_address_id` | 12 |
| Use a removed address, or one of another patient | Refused | 12 |
| Edit the patient's address and note afterwards | The request keeps the old ones | 13 |
| Send an empty note when the patient has one | The request has no note | 13, 14 |
| Same day with tomorrow's date in the request body | Saved with today's date | 16 |
| Same day at 00:30 in summer time | The UK date, not the UTC date | 16 |
| Normal with yesterday's date, today, and day 61 | Refused, saved, refused | 08 |
| A neighbour's name without a door number | Refused on the door number | 15 |
| An NHS number in the note, with and without spaces | Refused. The log does not have the number | 36 |
| Create for an inactive patient | 409 | 18 |
| Mark a patient inactive with an open request | The warning names it. The request stays open | 32 |
| Send `status`, `request_code` or `created_by` | Ignored | 19, 20 |
| Edit with an old version | 409, nothing changed | 26 |
| Edit or cancel a cancelled request | 409 | 24, 25 |
| Cancel without a reason | Refused | 25 |
| DR-10000 and DR-9999 | Sorted by number | 05 |
| An open request from last week | In the first rows, marked, still Scheduled | 05, 06 |
| Search by patient name | Found. The name is not in the URL | 03 |
| A list of 25 requests | The number of queries does not grow with the rows | 07 |
| The Deliveries tab of a main record | Includes requests of linked records | 29 |
| Each endpoint as rider | 403 | 34 |
| Count the tabs with one request in each status | They add up to All, except cancelled ones (B11) | 38 |
| Create for a patient without an address, with a typed address and postcode | Saved on the request. The patient's record does not change | 41, 42 |
| Create with a wrong postcode | Refused on the postcode | 41 |
| Send another patient's name or NHS number with the order | Ignored. The order decides | 40 |
| Details page as dispatcher | Only the last 4 digits of the NHS number | 45 |
| Create for a packed order without a package, once Packages is built | Refused on the order | 48 |
| Create with only `deliveries.view` | 403 | 34 |
