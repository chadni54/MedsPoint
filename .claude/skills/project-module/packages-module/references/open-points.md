# Open points

When a point is decided, write the decision and date in its row. Code facts were checked on 1 January 2027.

## A. Project and code

Decisions shared with the other module skills are recorded in their open-points.md.

| # | Topic | Now | Recommendation | Decision |
| --- | --- | --- | --- | --- |
| A1 | Orders B3: the user chose that Pack order only saves the status until Packages is drawn | Packages is now drawn, with a barcode | Replace the old button and endpoint with screen 72 | 1 Jan 2027: done. `POST /orders/{order}/pack` is gone |
| A2 | Orders packed before this module exists have no package | No orders in the local database on 1 January 2027 | Count them again before the migration. If there are any, ask the user. Do not invent barcodes | 1 Jan 2027: no orders in the local database at the migration. Count again for every other database |
| A3 | Who owns a list that starts from `orders`? | `DeliveryRepository` already reads `orders` for its search | `PackageRepository`, reading only. Changes go through the Orders module | 1 Jan 2027: built as suggested |

## B. Gaps in the wireframes

Settle B1 and B2 before the migration.

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | Where does the barcode come from? 7805001 looks like the order reference RX-ORD-7805 with 001 added, but the form says "attach the barcode, then scan or type" | Ready-made labels with any number, each used once. If Medspoint must make and print them, the number is made by the server, the field goes away, and printing is new work | 1 Jan 2027: **the user chose** ready-made labels. Two packages never have the same barcode. A number that was replaced (B2) can be used again, because the usual mistake is scanning the label of the next package |
| B2 | A wrong barcode was scanned, or the label is damaged. There is no screen to correct it, and the rider's scan would then fail | "Change barcode" on the package page while it is Ready, for `orders.dispense`, with the old number kept in the history | 1 Jan 2027: **the user chose** "Change barcode" while Ready, with the old number in the history |
| B3 | A failed delivery and a returned package have no status here. Only four tabs are drawn, and they add up to All | Show "Failed" in the Out for delivery tab, as orders B1 does. Settle "Returned" with the Returns module | 1 Jan 2027: built as suggested, not asked. Returned waits for the Returns module. The wireframes arrived on the same day, still open. See `returns-module` B2 Built with that module: the page shows Returned to pharmacy, the tab stays. |
| B4 | 72 shows all boxes ticked. Is that the start, or after staff ticked them? | Start empty. If they start ticked, the check means nothing | 1 Jan 2027: built as suggested, not asked |
| B5 | Which number comes first? The wireframes use PK-2012 | PK-1001, as for orders and delivery requests | 1 Jan 2027: built as suggested, not asked |
| B6 | The Status filter repeats the tabs | Build as drawn, as orders B22. It is the only way to list Failed alone | 1 Jan 2027: built as suggested, not asked |
| B7 | "Date: Last 30 days" does not say which date, and To pack rows have none | The date filter hides only delivered packages, by their ready date | 1 Jan 2027: built as suggested, not asked |
| B8 | Can one order have several packages? Each order has one on 71 | One | 1 Jan 2027: built as suggested, not asked |
| B9 | Half-finished packing: are ticks kept when staff leave? | No. The form is short. Warn about unsaved changes, as on other forms | 1 Jan 2027: built as suggested, not asked |

## C. Questions for the client

| # | Question | Until answered | Decision |
| --- | --- | --- | --- |
| C1 | Must a second person check the package? Orders C3 asks the same for dispensing. **Ask a pharmacist** | One person | 1 Jan 2027: built with the current answer. Still ask a pharmacist |
| C2 | Do fridge items or controlled drugs need their own mark on the package? **Ask a pharmacist** | Nothing special | 1 Jan 2027: built with the current answer. Still ask a pharmacist |
| C3 | May a dispatcher pack an order? | No. The dispatcher sees packages and creates delivery requests | 1 Jan 2027: built with the current answer. Still ask the client |
| C4 | Should staff find a package by scanning its barcode in the search field? The placeholder does not name it | Yes, for the whole barcode only | 1 Jan 2027: built as suggested, not asked |
| C5 | What is printed on the package besides the barcode? | Not part of Medspoint | 1 Jan 2027: nothing is printed |
