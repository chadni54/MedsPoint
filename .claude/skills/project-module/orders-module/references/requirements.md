# Requirements

From the wireframe file "Medspoint - Orders wireframes", read on 31 December 2026. There is no SRS for orders, so the OR IDs were made for this skill.

Basis: **W** shown or written in the wireframes. **M** already set by another module's skill. **N** proposed here and needs approval. **W/N** the feature is drawn but part of it is not.

## Contents

- Permissions
- Statuses and tabs
- Date rules
- Form fields
- Lists
- Enter an order
- Order details and stock
- Dispensing
- Packing and delivery
- Messages
- Acceptance tests

## Permissions

All codes are proposed (N). The wireframes show only Pharmacy staff.

| Code | Allows | Admin | Pharmacy | Dispatcher | Rider |
| --- | --- | --- | --- | --- | --- |
| `orders.view` | Lists and details | yes | yes | yes* | never |
| `orders.edit` | Enter and edit orders | yes | yes | yes* | never |
| `orders.dispense` | Start, check and finish dispensing | yes | yes | no* | never |

\* until the client confirms (open point C5). A dispatcher sees only the last 4 digits of the NHS number.

## Statuses and tabs

| Code (N) | Label | Tab | Meaning | Action in the list |
| --- | --- | --- | --- | --- |
| `received` | Order received | To dispense | Entered, waiting | Start dispensing, or View when stock is short |
| `dispensing` | Dispensing | Dispensing | Being checked, or checked and not packed yet | Continue |
| `packed` | Packed | Packed | Packed, barcode attached | View |
| `out_for_delivery` | Out for delivery | In delivery | With the rider | View |
| `delivered` | Delivered | Delivered | Finished | View |
| `failed` | Failed | In delivery (N) | Delivery failed | View |

Allowed changes:

- `received` to `dispensing`, when stock is enough
- `dispensing` to `packed`, only after Finish dispensing
- `packed` to `out_for_delivery`
- `out_for_delivery` to `delivered` or `failed`
- `failed` to `out_for_delivery`, when the delivery is rescheduled and leaves again (N)

What happens to a returned order is not drawn (open point B2). "Not enough stock" is a flag on a received order, not a status.

## Date rules

Both the first and the last day count. Every sample in the wireframes follows this:

| Start | Days | Ends on | First reminder, "10 days left" |
| --- | --- | --- | --- |
| 23/12/2026 | 30 | 21/01/2027 | 12/01/2027 |
| 23/12/2026 | 28 | 19/01/2027 | 10/01/2027 |
| 22/12/2026 | 30 | 20/01/2027 | 11/01/2027 |

- `ends_on = start_date + days_of_supply - 1`
- `first_reminder = ends_on - (days_before - 1)`. `days_before` is a reminder setting. Do not write 10 in the code.

The third row is a delivered order: its supply starts on the delivery day, 22/12, not on the day it was entered, 20/12. See open point B5 for which start date counts.

## Form fields

Which fields show depends on "How did this order come?".

| Field | New from GP (62a) | NHS App or GP (62b, 62c) | Medspoint (62) |
| --- | --- | --- | --- |
| Patient * | yes | yes | yes |
| RXWeb order ref * | yes | yes | yes |
| GP * | yes | | |
| Requested through * | | yes | |
| Approved GP request * | | | yes |
| Ordered by * | | | yes |
| Prescription date * | yes | yes | yes |
| Prescription type * | yes | yes | yes |
| Medicines * | yes | yes | yes |
| Set the next reminder | off at first | on, but off for eRD | on |
| Note for the pharmacy team | optional | optional | optional |

Limits and messages below are proposed unless marked W.

| Field | Rule | Error message |
| --- | --- | --- |
| How did this order come? | one of three | Choose how this order came. |
| Patient | an active patient | Select the patient. |
| RXWeb order ref | up to 30 characters, used once in all orders (W). Trim it and compare in capitals. Do not enforce the RX-ORD- form | Enter the RXWeb order ref. When used: "Already used in ORD-1255, Helen Carter" (W) |
| GP | a GP, shown as "Dr. Helen Moss · Sample Park Surgery" | Select the GP. |
| Requested through | NHS App and eRD batch (W), GP surgery or clinic (hint, W), GP website (named in the note, W) | Choose where the patient asked. |
| Approved GP request | approved or partly approved, of this patient, with no order yet | Select the approved GP request. |
| Ordered by | Website, BeWell app, Pharmacy staff (W). Filled from the GP request (N) | Choose who ordered. |
| Prescription date | a date, not in the future | Enter a valid prescription date. |
| Prescription type | One-off, Repeat, eRD. "eRD batch" and type eRD always go together (N) | Select the prescription type. |
| Medicine, strength, form | from the medicines list, at least one row | Add at least one medicine. |
| Quantity | whole number, 1 or more | "Amlodipine 5 mg: enter a quantity of 1 or more" (W) |
| Days of supply | whole number, 1 or more | [medicine]: enter the days of supply. |
| Start date | a date for each medicine | [medicine]: enter a valid start date. |
| Same medicine twice | same medicine, strength and form (N) | [medicine] is added twice. Remove one row. |
| Note | up to 500 characters | |

Quantity and days of supply are separate: 60 tablets can last 30 days. Do not work one out from the other.

## Lists

| ID | Requirement | Basis |
| --- | --- | --- |
| OR-01 | Tabs All, To dispense, Dispensing, Packed, In delivery and Delivered, each with its count | W |
| OR-02 | All shows order ID, patient, RXWeb ref, medicines, how it came, entered on, status, action | W |
| OR-03 | "How it came" shows the exact source: Website, BeWell app, Pharmacy staff, New from GP, NHS App, eRD batch | W |
| OR-04 | Search by order ID, RXWeb ref, patient or medicine | W |
| OR-05 | Filters: status (All tab only), how it came, date. The date filter starts on the last 30 days | W |
| OR-06 | To dispense shows stock instead of status, oldest order first | W |
| OR-07 | Each row shows its next action: Start dispensing, Continue or View | W |
| OR-08 | An order without enough stock shows View, not Start dispensing | W on To dispense, N on All |
| OR-09 | Nothing found: say so and offer Clear filters. The tabs stay | W |
| OR-10 | The To dispense list also opens from the dashboard | W |

## Enter an order

| ID | Requirement | Basis |
| --- | --- | --- |
| OR-11 | Staff copy the details from RXWeb and choose one of three ways the order came | W |
| OR-12 | The fields change with the way chosen | W |
| OR-13 | New from GP: no GP request is needed. Staff choose the GP | W |
| OR-14 | NHS App or GP, and eRD: no GP request is needed. Staff choose where the patient asked | W |
| OR-15 | Through Medspoint: staff choose the patient's approved GP request | W |
| OR-16 | From a GP request, the form is filled with only the approved medicines and linked to it | M, GP-42 |
| OR-17 | A patient who is not in Medspoint is added first | W |
| OR-18 | An inactive patient cannot have a new order | M, PAT-39 |
| OR-19 | Staff add and remove medicine rows: medicine, strength, form, quantity, days of supply, start date | W |
| OR-20 | The system shows the end date of each medicine | W |
| OR-21 | An RXWeb order reference can be used only once. The error names the other order and patient | W |
| OR-22 | Set the next reminder: the first reminder date and days left show under the box | W |
| OR-23 | New from GP starts without a reminder. Staff tick it if the GP made it a repeat | W |
| OR-24 | An eRD order gets no reminder. The box cannot be ticked | W/N, locking it is proposed |
| OR-25 | Medicines that end 7 days or more apart get their own reminder (open point B8) | W |
| OR-26 | On save, the system creates the order ID, such as ORD-1256, and the order is received | W |
| OR-27 | The order opens with a confirmation and the next step, Start dispensing | W |
| OR-28 | If two people edit the same order, the second to save is asked to reload first | N |

## Order details and stock

| ID | Requirement | Basis |
| --- | --- | --- |
| OR-29 | The page shows patient, prescription, medicines with stock, and progress with time and person | W |
| OR-30 | Each medicine shows In stock or Not enough stock | W |
| OR-31 | If any medicine is short, show how many are needed and how many are in stock | W |
| OR-32 | Dispensing cannot start until there is enough stock. The page offers View in Inventory | W |
| OR-33 | When stock is added, the order can start without another step | W |
| OR-34 | Edit order is offered while the order is received. Later edits are refused | W/N, the refusal is proposed |

## Dispensing

| ID | Requirement | Basis |
| --- | --- | --- |
| OR-35 | Start dispensing saves the time and staff member | W |
| OR-36 | Staff check each medicine, one by one. "1 of 2 medicines checked" shows below | W |
| OR-37 | Save and continue later keeps the checks. Continue opens them again | W |
| OR-38 | Finish dispensing is refused while a medicine is unchecked. The message names it | W |
| OR-39 | Finish takes the quantities from stock and shows the stock left | W, from 420 to 390 |
| OR-40 | Finish checks the stock again and is refused if it is no longer enough | N |

## Packing and delivery

| ID | Requirement | Basis |
| --- | --- | --- |
| OR-41 | After Finish, the page offers Print label and Pack order. The status is still Dispensing | W |
| OR-42 | Packing attaches a barcode, and the order becomes Packed | W |
| OR-43 | Until Packages is drawn, Pack order opens Create delivery request. **Replaced on 1 January 2027:** it opens Pack order, screen 72, of `packages-module` | W |
| OR-44 | Staff create the delivery request, and a rider delivers it | W, Deliveries module |
| OR-45 | When the rider leaves, the order is Out for delivery, with the time and rider | W |
| OR-46 | A delivered order shows its full history, with View delivery and View reminder | W |
| OR-47 | A failed order shows the reason, with View delivery. The delivery is rescheduled or the package is returned | W |
| OR-48 | After delivery, the next reminder starts | W |

## General

| ID | Requirement | Basis |
| --- | --- | --- |
| OR-49 | Every step is kept with its time and person, and is never changed | W/N |
| OR-50 | Orders are never deleted | N |
| OR-51 | The Orders tab of the patient record shows the same orders | M |
| OR-52 | An order of a linked patient is saved on the main record | M, PAT-47 |
| OR-53 | Pressing Save, Start or Finish twice has the effect of once | N |
| OR-54 | Riders cannot open orders | M |

## Messages

Use these exact words. "/" separates the bold first line from the second.

| When | Message | Basis |
| --- | --- | --- |
| Order saved | Order ORD-1256 saved for Martin Reid / Next step: start dispensing. | W |
| Not enough stock | Lansoprazole 30 mg: 28 needed, 10 in stock / Order more stock. Dispensing can start when the stock is added. | W |
| A medicine is not checked | 1 medicine is not checked / Check Ramipril 5 mg before you finish dispensing. | W |
| Dispensing finished | Dispensing finished for ORD-1256 / Next step: pack the medicine and attach the barcode. | W |
| Delivery failed | Delivery failed: nobody was at home / The delivery is rescheduled, or the package is returned to the pharmacy. | W |
| Nothing found | No orders found / Check the order ID or RXWeb ref, or clear the filters. | W |
| No GP request needed | No GP request is needed in Medspoint. | W |
| Someone else saved first | This order was changed by someone else. Reload the page to see the latest details. | N |

An inactive patient uses the message in the `patients-module` skill: "This patient is inactive. Make the patient active first."

## Acceptance tests

| Test | Expected | Covers |
| --- | --- | --- |
| Open Orders with orders in every status, also failed | The tab counts add up to All | 01 |
| Open To dispense | Oldest first, with stock. A short order shows View | 06, 08 |
| Search for a reference that does not exist | "No orders found" and Clear filters | 09 |
| Start 23/12/2026, 30 days, reminder 10 days before | Ends 21/01/2027, first reminder 12/01/2027 | 20, 22 |
| Start 23/12/2026, 28 days | Ends 19/01/2027, first reminder 10/01/2027 | 20, 22 |
| Send a different `ends_on` in the request | Ignored or refused, the server's date is saved | 20 |
| Save with a used reference and a quantity of 0 | Both errors at once, nothing saved | 21, fields |
| Save two orders with the same reference at the same time | One saved, the other gets the used reference error, not a 500 | 21 |
| Edit an order without changing its reference | Saved | 21 |
| New from GP with a GP request attached | Refused | 13 |
| Through Medspoint with a Pending or rejected GP request | Refused | 15 |
| Through Medspoint with another patient's request | Refused | 15 |
| Enter an order from a partly approved request | Only the approved medicines | 16 |
| eRD batch with Set the next reminder on | No reminder is set | 24 |
| Order for an inactive patient | Refused with a message | 18 |
| Two medicines ending 7 and 8 days apart | One reminder for 7 days, two for 8, until B8 is decided | 25 |
| Start dispensing with 28 needed and 10 in stock | Refused with both numbers | 31, 32 |
| Add the missing stock | Start dispensing works, no other step | 33 |
| Edit an order after dispensing starts | Refused | 34 |
| Check one of two, leave, and come back | One is still checked | 37 |
| Finish with one unchecked, calling the API directly | Refused, stock unchanged | 38 |
| Finish 30 tablets with 420 in stock | 390 left, status still Dispensing | 39, 41 |
| Finish twice quickly | Stock goes down once | 39, 53 |
| Two orders of 30 with 40 in stock, both started, finished at the same time | One finishes, the other is refused. Stock never goes below 0 | 40 |
| Pack an order that is not finished | Refused | 42 |
| Two people edit the same order | The second gets the reload message | 28 |
| A dispatcher opens an order | Only the last 4 digits of the NHS number | Permissions |
| A rider calls an order endpoint | 403 | 54 |
