# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No package can return yet: nothing sets Out for delivery | See A1 of `failed-deliveries-module` | The same answer for both. Build them together | 1 Jan 2027: built together |
| A2 | Who records "brought back"? | The rider app is not built | Service method with tests, without an endpoint. Staff can confirm without it | 1 Jan 2027: built as suggested, not asked. `ReturnService::broughtBack()` |

## B. Gaps and contradictions

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | The order's status after the return. `orders-module` B2 waits for this module | It stays Failed until the delivery is rescheduled. Then it becomes Packed. Orders that are never delivered stay in the tab In delivery: if the client wants to close them, add a status "Returned" to orders. **Ask the user** | 1 Jan 2027: built as suggested, not asked |
| B2 | The package's tab after the return. `packages-module` B3 waits for this module. Only four tabs are drawn | It stays with Failed in Out for delivery, and its page says that it is at the pharmacy. With an order status "Returned" (B1) it would get its own badge | 1 Jan 2027: built as suggested, not asked |
| B3 | 117 shows "No one home" and 119 "No one home, package not opened" for the same return | The rider's comment on both. The list cuts a long one. Without a comment, the failure reason | 1 Jan 2027: built as suggested, not asked |
| B4 | When does a return appear: when staff start it, or when the rider brings it? F12 step 3 says "until staff have it", but both waiting rows on 117 have a time | When staff start it, or a package on its way is on no list here | 1 Jan 2027: built as suggested, not asked |
| B5 | The package never arrives: lost, or the rider left. No screen | It stays Waiting. Show the days it waits. Ask the client what happens then (C4) | 1 Jan 2027: it stays Waiting, with the day it started. Still ask the client |
| B6 | The package comes back open or damaged. 119 mentions "package not opened" | Staff write it in the comment. Ask the pharmacist if it needs its own field (C1) | 1 Jan 2027: built as suggested, not asked |
| B7 | Should staff scan the barcode, in place of a tick? Packages have one, and a scan cannot be wrong by habit | As drawn, a tick. Suggest the scan to the client | 1 Jan 2027: a tick, as drawn |
| B8 | Can a return be stopped, when the patient calls and the rider is still near? | No. Confirm it and reschedule | 1 Jan 2027: built as suggested, not asked |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | May returned medicine go back into stock, and must it be destroyed after some time? **Ask a pharmacist.** `inventory-module` C7 waits for this | Nothing automatic. Staff use the stock form of Inventory, which has no fitting reason yet | 1 Jan 2027: nothing automatic. **Still ask a pharmacist** |
| C2 | May a dispatcher confirm a return, or only pharmacy staff? The person takes over medicine | Everyone with `deliveries.edit` | 1 Jan 2027: built with the current answer. Still ask the client |
| C3 | Do controlled drugs need a second person or a register? **Ask a pharmacist** | Nothing special. Do not present this page as a legal register | |
| C4 | What must staff do when a package is lost? It holds a patient's name and medicine, so it can be a data breach that must be reported | Not in Medspoint | |
