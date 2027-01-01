# Screens

**There are no wireframes for Inventory.** The screens were designed while building, on 1 January 2027. If wireframes arrive, follow those.

The shared layout is in the `patients-module` skill. "Inventory" is in the Pharmacy group of the sidebar, below Medicines, with the number of medicines that need attention.

## Inventory list (`InventoryListPage.vue`)

- Tabs: All, Needs attention, Expiring soon, Expired, each with its count
- Search by medicine. State filter, on the All tab only
- Columns: Medicine, In stock, Reorder level, Runs out, Suggested order, State, Action
- Action: Stock in with `inventory.edit`, otherwise View
- An estimate that is missing shows "—". The details page gives the reason

## Medicine (`InventoryMedicinePage.vue`)

- A box at the top when stock has expired
- **Stock:** available stock, levels, what waiting orders need. Change levels
- **Forecast:** average use, run-out date, demand, suggested order, and that it is an estimate
- **Dispensed:** a bar for each day or week, with the same numbers as a table
- **Batches:** number, expiry, stock. Actions: Stock out for an expired batch, Adjust, Correct
- **History:** filters for kind and dates

## Dialogs

Stock in, Stock out, Adjust stock, Correct batch and Change levels share `StockForm.vue`.

- The unit is always beside the quantity. With a pack size, Stock in has Packs and Loose, and shows the total.
- The `request_id` is made when the dialog opens, and stays the same when saving is tried again.
- On `STOCK_CHANGED`, the dialog stays open with the new number.

## In other modules

- **Order page:** while checking, "Take from" shows the batches, with Change when there is a choice. After dispensing, "Batch" shows what was used. A batch that expires before the supply ends has a warning. "View in Inventory" opens the first medicine that is short.
- **Medicines page:** Pack size, and the stock as a link to Inventory.

States use text and an icon, not only colour.
