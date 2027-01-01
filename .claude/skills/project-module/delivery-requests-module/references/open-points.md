# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027; check them again before relying on them.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md: snake_case JSON, upper-case error codes, MySQL with SQLite in tests.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | No SRS, and the module was built before its own wireframes arrived | The PDF "Packages and delivery requests" came on 1 January 2027, after the build | Follow the PDF. The differences are in SKILL.md, "What must change" | 1 Jan 2027: the user sent the wireframes. The skill and the code follow them |
| A2 | The name in the code | Other skills and comments say "the Deliveries module" | Domain `Deliveries`, table `delivery_requests`. Later delivery modules get their own domains | 1 Jan 2027: built as suggested, not asked |
| A3 | Wireframe versions | Screens 33 to 35 are in both patients PDFs. The layout looks the same | Use v2, as `patients-module` does | 1 Jan 2027: built as suggested, not asked |

## B. Contradictions

| # | Point | Sources | Suggestion | Decision |
| --- | --- | --- | --- | --- |
| B1 | Which delivery types are there? | Client's table and proposal: **Special / Normal**, never explained. Wireframes 16 and 33, and SRS 02: **Normal / Same day** | Two types, with Same day being what the proposal calls Special. **Ask for the label.** If Special means something else, such as fridge items or controlled drugs, the same-day date rule is wrong | 1 Jan 2027: **the user chose** Normal / Same day |
| B2 | Which statuses? | Proposal: Pending, Package Ready, Assigned, In Progress, Completed, Failed, Reassigned, Returned. Wireframe 16: Scheduled, Rider assigned, Out for delivery, Delivered, Delivered to neighbour, Failed, Rescheduled, Returned to pharmacy | The wireframe's words. They are newer in detail and match the order statuses already built | 1 Jan 2027: **the user chose** the wireframe's names |
| B3 | When may a request be created? | Proposal: before packing, as "Pending", waiting for the package. Wireframes F3 and 33: after packing, "once the medicine is ready". But ORD-1255 is chosen on 33 and is only "Order received" on 60 | Only for a Packed order, or one whose delivery failed. No Pending status is then needed. If staff must book ahead, add `pending`, and decide what moves it to `scheduled` | 1 Jan 2027: **the user chose** only after packing. No Pending status |
| B4 | What is "3 to 4 days"? | 33 only. Its example date, 28/12/2026, is a bank holiday in England | Propose today + 4 calendar days, and let staff change it. No rule for weekends and bank holidays until the client gives the delivery days | 1 Jan 2027: built as suggested, not asked |
| B5 | After a failure: the same request again, or a new one? | 16 shows two requests for ORD-1121: one Failed, then a new one the next day. The line below says "Failed → Rescheduled", and the proposal moves the same request back to Assigned | A new request. The database rule allows it. Settle it fully with Failed deliveries | 1 Jan 2027: built as suggested, not asked. F7 says "The delivery is rescheduled, or the package is returned", screen 107, which was not sent. **Open again:** the wireframes of screens 107 to 126, received on 1 January 2027, keep the same request. See `failed-deliveries-module` B1 **Changed on 1 Jan 2027:** the same request is rescheduled, and a second one is refused. |
| B6 | May staff set Out for delivery, Delivered or Failed by hand until the rider app exists? | Not in any source | No. Ask the user, because orders then stay Packed for ever. If yes, add one method for each step, which also moves the order | 1 Jan 2027: **the user chose** no. Requests stay Scheduled until the rider modules are built |
| B7 | Can a request be cancelled? | Not in any source. Without it, a wrong request blocks its order | Yes, while Scheduled, with a reason | 1 Jan 2027: built as suggested, not asked |
| B8 | Two open deliveries, one card | 35 shows DR-3101, out for delivery, and not the new DR-3113 | The one furthest along, then the earliest date, and "1 more open delivery" | 1 Jan 2027: built as suggested, not asked |
| B9 | Who fills the six details? | 78, 33, 34 and 80 say "Copy these details by hand from RXWeb". But Medspoint already has them: staff copied them for the patient and the order, and 34 shows name, NHS number and contact number filled for a request without an order | Fill all six. Name, NHS number, contact number and prescription reference are read-only, because typing them again can join one patient's order to another's details. Address and postcode can be changed, for this request only. With several saved addresses, offer to choose one. Correct a wrong name or number on the patient record. **If the client wants them typed**, as a second check, compare the name, NHS number and reference with the order and refuse a difference. **Ask the user before building** | 1 Jan 2027: **the user chose** all six filled in, and only address and postcode can be changed, for this request only |
| B10 | How is the list sorted? | 76 is newest first. The built list has open requests first, by delivery date, so that late ones are on top | Newest first, as drawn. "Date passed" in the Delivery date filter finds the late ones | 1 Jan 2027: built as suggested, not asked |
| B11 | Can staff still cancel, and in which tab are cancelled requests? | Cancelled has no tab, and no button on 79. The tabs drawn add up to All. Delivered to neighbour and Returned have no tab either | Keep Cancel request. Cancelled requests show in All and through the Status filter, so All can be more than the sum. Delivered to neighbour counts in Delivered, Returned in Failed | 1 Jan 2027: built as suggested, not asked |
| B12 | Which order, when the form opens from the patient or the list, and several are ready? | 33 names one order and has no field for it | Keep the built Order field. With one ready order it is already chosen | 1 Jan 2027: built as suggested, not asked |
| B13 | Where is the history? | 79 has Progress and no history of edits | Show both: Progress, with the changes below it | 1 Jan 2027: built as suggested, not asked |
| B14 | Does an address typed on the form go to the patient record? | 34 no longer sends staff there, but the record would keep its "No address" flag | No. Save it on the request only, and link to the patient. Older rules say that requests and patients do not change each other | 1 Jan 2027: **the user chose** this request only, with B9 |
| B15 | How is a typed address saved? | `patient_address_id` is required in the table. A typed address has none | A new migration makes it nullable. Empty means typed | 1 Jan 2027: built. The server compares the text with the saved addresses, and sets `patient_address_id` when one is the same |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Until what time can a same-day delivery be created? | No limit | 1 Jan 2027: built with the current answer. Still ask the client |
| C2 | Can one delivery hold several orders of a patient? The proposal has a package count | One order for each request, as drawn | 1 Jan 2027: built with the current answer. Still ask the client |
| C3 | May the rider see the contact number? The proposal says both: only name and address, and also contact number and notes in the app | Not sent, as patients D12. Settle it with the rider app | 1 Jan 2027: built with the current answer. Still ask the client |
| C4 | May we store a neighbour's name? It is personal data of someone who did not agree | Built as drawn. Ask who is responsible for data protection, and how long to keep it | 1 Jan 2027: built with the current answer. Still ask the client |
| C5 | Is a delivery without an order possible? The client's table does not name the order | No: the order is required, as drawn | 1 Jan 2027: built with the current answer. Still ask the client |
| C6 | Who may cancel, and is a reason needed? | Everyone with `deliveries.edit`, with a reason | 1 Jan 2027: built with the current answer. Still ask the client |
| C7 | Which number comes first? The wireframes use DR-3101 as an example | DR-1001, as for orders and patients | 1 Jan 2027: built with the current answer. Still ask the client |
| C8 | Does the patient's own change, through the link, alter only this request or also the patient's note? Patients C18 | Only this request. Settle it with Notifications | 1 Jan 2027: built with the current answer. Still ask the client |
| C9 | Are time slots needed? 19 mentions a "time slot" in the message | Not built. Ask with Schedule | 1 Jan 2027: built with the current answer. Still ask the client |
