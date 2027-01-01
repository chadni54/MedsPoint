# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | Nothing can fail yet. 115 needs a delivery that is out with a rider, and nothing sets Out for delivery | The user chose that staff do not set Delivered or Failed by hand until the rider app exists (`delivery-requests-module` B6). 115 now lets staff record a failure | Build the rider app's pickup first, or build this module now and accept that its pages stay empty. A button "Out for delivery" for staff would make it usable, but changes B6. **Ask the user before building** | |
| A2 | Who starts the new assignment? | Only `ScheduleService` changes `delivery_assignments` | Keep it so. This module calls a new method there | |
| A3 | Two modules need each other: starting a return, and reading the attempt | Nothing is built | This module uses `ReturnService`. Returns reads only the model `DeliveryFailure` | |

## B. Gaps and contradictions

Settle B1 to B3 before the migration.

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | After a failure: the same request or a new one? `delivery-requests-module` B5 was built as "a new request", not asked. Screen 16 shows two DR numbers for ORD-1121. But 110, 112 and 126 keep the DR number, and 126 shows DR-2871 failing and being delivered | The same request, as the newer wireframes show. Creating a second one for a failed order must then be refused. **Ask the user**, because it changes built code | |
| B2 | 112 gives the package to Leila Hassan, but Sam Carter still has it. No screen shows the hand-over, and F11 has no return in this path | Allow it. Show "Sam Carter still has PK-2004" when another rider is chosen. The pickup scan of the new rider is the proof. Stricter: another rider only after a confirmed return. **Ask the user** | |
| B3 | Which failure reasons are there? Only "No one home" and "Address not found" are drawn. "Patient moved" is a rider comment on 117 | `no_one_home`, `address_not_found`, `patient_moved`, `refused`, `other`. "Other" needs a comment. **Ask the user** | |
| B4 | Can staff reschedule while the package is returning? 113 says "unless staff reschedule it", 114 has no button | Only after the return is confirmed, from Returns (122) | |
| B5 | Does a confirmed return stay in this list? DR-3081 was returned on 18/12 and is not on 107, and there is no tab for it | It leaves the list. Returns and Delivery history have it | |
| B6 | The reason was "Address not found", but 110 has no address, and a request can be edited only while Scheduled. The next rider gets the same wrong address | Add the address, postcode and note to the form, already filled, for this request only. Keep the old address with the attempt. **Ask the user** | |
| B7 | 110 is a same-day delivery's only way to another date. `delivery-requests-module` says that same day is always today | Allow it here, as 126 shows. The type stays | |
| B8 | 109 shows the contact number, 107 does not | As drawn. `deliveries.view` already shows it on the request | |
| B9 | Staff recorded a failure by mistake. No screen takes it back | Reschedule for today with the same rider. Do not build "undo": the history must stay true | |
| B10 | The rider's phone was offline. Staff recorded a failure, and later the app sends "Delivered" | Refuse with 409, and show it to staff. Settle it with the rider app | |
| B11 | How many times is a delivery tried? | No limit. Show the earlier attempts | |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | May a dispatcher record a failure, reschedule and start a return? | Yes, as for the other delivery work | |
| C2 | May a package stay with a rider overnight? **Ask a pharmacist**, above all for fridge items and controlled drugs | Nothing is refused. It is shown | |
| C3 | How long may a package wait before the medicine cannot be delivered any more? **Ask a pharmacist** | No limit | |
| C4 | Is the patient called when a delivery fails? | Staff decide. Nothing is sent | |
| C5 | How long are comments about a patient's home kept? | Kept, as the other delivery records | |
