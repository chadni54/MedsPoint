# Orders

An order is a prescription that staff copy from RXWeb. Staff enter it, check each medicine, take it from the stock and pack it. See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/orders.php`.

## Rules for every endpoint here

- **NHS number:** people with `patients.view_nhs_number` receive all 10 digits. Everybody else receives `******0018`. An NHS number in `note` is refused with `422`.
- **Status:** no endpoint accepts a status. Each step checks the one before it, and a step that does not fit gives `409` with `code` `WRONG_STATUS`.
- **Orders are never deleted.** Each step is kept with its time and person.
- **Dates** are `YYYY-MM-DD`, and "today" is the date in the UK. Times are in UTC.
- **Limits:** 120 requests per minute for each person. Requests that change something are also limited to 60 per minute together.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

| Status | Meaning | Next step |
| --- | --- | --- |
| `received` | Entered, not started | edit, start dispensing |
| `dispensing` | Staff check the medicines. After Finish, `dispensed_at` is set and the status stays the same until the order is packed | check, finish, pack |
| `packed` | Ready for delivery | |
| `out_for_delivery`, `delivered`, `failed` | Set by the Deliveries module, which is not built yet | |

"Saved order" below means the following. `is_short` is `true` when there is not enough stock for the order.

```json
{ "id": "019b7400-0000-7000-8000-000000000040", "order_code": "ORD-1256", "status": "received", "version": 1, "is_short": false }
```

## Orders

### POST /api/v1/orders/search

Lists orders, 25 on a page, with the number of orders in each tab. The newest are first, but in the `to_dispense` tab the oldest. It is a `POST` so that a typed patient name is not in the web address or the server's access log.

**Access:** staff session with `orders.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `tab` | string | no | `to_dispense`, `dispensing`, `packed`, `in_delivery` (with `failed`) or `delivered`. All without it |
| `status` | string | no | one of the six statuses |
| `search` | string | no | max 120. Part of the order ID, RXWeb reference, patient name or ID, or a medicine |
| `source` | string | no | see `source` of a new order |
| `days` | integer | no | `7`, `30`, `90` or `365`. `30` when it is left out, every date when it is `null`. It hides only delivered orders |
| `patient_id` | string | no | uuid. Includes the orders of linked records |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "orders": [
      {
        "id": "019b7400-0000-7000-8000-000000000040",
        "order_code": "ORD-1256",
        "patient": { "id": "019b7400-0000-7000-8000-000000000001", "full_name": "Test Patient" },
        "rxweb_order_ref": "RX-ORD-0001",
        "items": [{ "label": "Amlodipine 5 mg", "quantity_label": "30 tablets", "days_of_supply": 30 }],
        "source": "pharmacy_staff",
        "entered_at": "2026-12-22T11:15:00+00:00",
        "status": "received",
        "is_short": false
      }
    ],
    "counts": { "all": 64, "to_dispense": 11, "dispensing": 3, "packed": 4, "in_delivery": 6, "delivered": 40 },
    "meta": { "page": 1, "per_page": 25, "total": 64, "last_page": 3 }
  }
}
```

**Errors:** `401`, `403`, `404` unknown patient, `422`.

### GET /api/v1/orders/{order}

Returns one order.

**Access:** staff session with `orders.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "order": {
      "id": "019b7400-0000-7000-8000-000000000040",
      "order_code": "ORD-1256",
      "status": "received",
      "version": 1,
      "patient": {
        "id": "019b7400-0000-7000-8000-000000000001",
        "patient_code": "PT-1001",
        "full_name": "Test Patient",
        "nhs_number": "9990000018",
        "mobile": "+447700900123"
      },
      "rxweb_order_ref": "RX-ORD-0001",
      "entry_way": "medspoint_repeat",
      "source": "pharmacy_staff",
      "gp_surgery": null,
      "gp": null,
      "gp_request": { "id": "019b7400-0000-7000-8000-000000000020", "request_code": "GPR-0297" },
      "prescription_date": "2026-12-22",
      "prescription_type": "repeat",
      "set_reminder": true,
      "reminders": [{ "id": "019b7400-0000-7000-8000-000000000060", "status": "scheduled", "next_reminder_on": "2027-01-12" }],
      "note": null,
      "items": [
        {
          "id": "019b7400-0000-7000-8000-000000000050",
          "medicine_id": "019b7400-0000-7000-8000-000000000010",
          "medicine_name": "Amlodipine",
          "strength": "5 mg",
          "product_name": "Istin",
          "dosage_form": "tablet",
          "label": "Amlodipine 5 mg (Istin, tablet)",
          "quantity": 30,
          "quantity_unit": "tablets",
          "quantity_label": "30 tablets",
          "days_of_supply": 30,
          "start_date": "2026-12-23",
          "ends_on": "2027-01-21",
          "in_stock": 420,
          "is_checked": false,
          "stock_left": null,
          "batches": [{ "id": "019b7400-0000-7000-8000-000000000070", "batch_number": "AB123", "expires_on": "2027-12-31", "quantity": 420, "is_expired": false, "expires_soon": false }],
          "suggested_batches": [{ "batch_id": "019b7400-0000-7000-8000-000000000070", "quantity": 30 }],
          "dispensed_batches": []
        }
      ],
      "shortages": [],
      "entered_at": "2026-12-22T11:15:00+00:00",
      "dispensing_started_at": null,
      "dispensed_at": null,
      "events": [{ "event": "received", "done_by": "Test Staff", "created_at": "2026-12-22T11:15:00+00:00" }]
    }
  }
}
```

- `shortages` has a row for each medicine without enough stock: `{ "medicine": "Lansoprazole 30 mg", "needed": 28, "in_stock": 10 }`.
- `reminders` are the [reminders](Reminders.md) of this order. It is empty for people without `reminders.view`. `next_reminder_on` is `null` when no message is planned.
- `in_stock` leaves out expired batches.
- `stock_left` is the stock just after this order took its quantity.
- `batches` are the ones to choose from, and `suggested_batches` the ones that expire first. Both are empty once the stock is taken.
- `dispensed_batches` is what the patient got: `{ "batch_number": "AB123", "expires_on": "2027-12-31", "quantity": 30 }`. It is empty for orders from before batches were recorded.

**Errors:** `401`, `403`, `404`.

### GET /api/v1/orders/approved-gp-requests/{patient}

Returns the approved and partly approved GP requests of a patient that have no order yet, with only the approved medicines.

**Access:** staff session with `orders.edit`. **Rate limit:** 120 per minute.

| Query parameter | Type | Required | Rules |
| --- | --- | --- | --- |
| `order_id` | string | no | uuid. While editing an order, its own request is in the list too |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "gp_requests": [
      {
        "id": "019b7400-0000-7000-8000-000000000020",
        "request_code": "GPR-0297",
        "approved_on": "2026-12-19",
        "source": "pharmacy_staff",
        "items": [
          { "medicine_id": "019b7400-0000-7000-8000-000000000010", "medicine_name": "Amlodipine", "strength": "5 mg", "quantity": 30, "quantity_unit": "tablets" }
        ]
      }
    ]
  }
}
```

**Errors:** `401`, `403`, `404`, `422`.

### POST /api/v1/orders

Enters an order. The server works out the end dates: the start date is day 1.

**Access:** staff session with `orders.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `entry_way` | string | yes | `new_from_gp`, `gp_repeat` or `medspoint_repeat` |
| `source` | string | for the two repeats | `gp_repeat`: `nhs_app`, `gp_surgery`, `gp_website` or `erd_batch`. `medspoint_repeat`: `website`, `bewell_app`, `pharmacy_staff` or `reminder` |
| `patient_id` | string | yes | uuid. A linked record is saved on its main record |
| `rxweb_order_ref` | string | yes | max 30, used only once, whatever the letter case |
| `gp_surgery_id` | string | for `new_from_gp` | uuid of an active surgery. Refused for the other ways |
| `gp_id` | string | when the surgery has an active GP | uuid of an active GP of that surgery |
| `gp_request_id` | string | for `medspoint_repeat` | uuid of an approved request of this patient without an order. Refused for the other ways |
| `prescription_date` | string | yes | `YYYY-MM-DD`, not in the future |
| `prescription_type` | string | yes | `one_off` or `repeat`. `erd` only, and always, with `erd_batch` |
| `set_reminder` | boolean | yes | `true` plans the reminders of a `repeat` order when it is saved, and is refused for `one_off`. Always `false` for eRD |
| `note` | string | no | max 500 |
| `items` | array | yes | 1 to 50 medicines, each only once |
| `items.*.medicine_id` | string | yes | uuid of an active medicine. With a GP request, one that the GP approved |
| `items.*.quantity` | integer | yes | 1 to 10000 |
| `items.*.days_of_supply` | integer | yes | 1 to 366 |
| `items.*.start_date` | string | yes | `YYYY-MM-DD` |

**Response `201`**: `data.order` is a saved order.

**Errors:** `401`, `403`, `422` with every problem at once and nothing saved, and `409` with `PATIENT_INACTIVE`. A used reference has `code` `RXWEB_REF_USED` and names the other order:

```json
{
  "success": false,
  "message": "Validation Failed",
  "code": "RXWEB_REF_USED",
  "errors": {
    "rxweb_order_ref": ["Already used in ORD-1240, Test Patient"],
    "used_in": { "id": "019b7400-0000-7000-8000-000000000041", "order_code": "ORD-1240" }
  }
}
```

### PATCH /api/v1/orders/{order}

Changes an order that is still `received`. Its reminders change with it. Send every field of `POST /api/v1/orders`, not only the changed ones, because the fields depend on each other. An order keeps its own GP and medicines, also when they became inactive.

**Access:** staff session with `orders.edit`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the version that was loaded |

**Response `200`**: `data.order` is a saved order. The version stays the same when nothing changed.

**Errors:** `401`, `403`, `404`, `422` as for a new order, and `409` with `VERSION_CONFLICT`, `WRONG_STATUS` or `PATIENT_INACTIVE`.

## Dispensing

### POST /api/v1/orders/{order}/start-dispensing

Saves the time and person, and changes the status to `dispensing`. It takes nothing from the stock.

**Access:** staff session with `orders.dispense`. **Rate limit:** 60 per minute.

**Response `200`**: `data.order` is a saved order.

**Errors:** `401`, `403`, `404`, and `409` with `WRONG_STATUS` or `NOT_ENOUGH_STOCK`:

```json
{
  "success": false,
  "message": "Lansoprazole 30 mg: 28 needed, 10 in stock",
  "code": "NOT_ENOUGH_STOCK",
  "errors": { "shortages": [{ "medicine": "Lansoprazole 30 mg", "needed": 28, "in_stock": 10 }] }
}
```

### PUT /api/v1/orders/{order}/checks

Saves the tick of one medicine, so that two people do not undo each other's ticks.

**Access:** staff session with `orders.dispense`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `item_id` | string | yes | ID of the medicine in this order (`items.*.id`, not `medicine_id`) |
| `is_checked` | boolean | yes | |

**Response `200`**

```json
{ "success": true, "message": "", "data": { "item": { "id": "019b7400-0000-7000-8000-000000000050", "is_checked": true } } }
```

**Errors:** `401`, `403`, `404` also for a medicine of another order, `409` with `WRONG_STATUS`, `422`.

### POST /api/v1/orders/{order}/finish-dispensing

Checks the stock again and takes the quantities from it: all medicines or none. The status stays `dispensing`. Each batch that is used is kept in the [stock history](Inventory.md).

**Access:** staff session with `orders.dispense`. **Rate limit:** 60 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `batches` | array | no | max 200. A medicine without rows uses the batches that expire first |
| `batches.*.item_id` | string | yes | ID of the medicine in this order (`items.*.id`) |
| `batches.*.batch_id` | string | yes | uuid of a batch of this medicine that has not expired |
| `batches.*.quantity` | integer | yes | 1 or more. The rows of a medicine add up to its quantity |

**Response `200`**: `data.order` is a saved order.

**Errors:** `401`, `403`, `404`, `409` with `WRONG_STATUS`, `NOT_ENOUGH_STOCK` or `BATCH_CHANGED` (a chosen batch has too little left, or has expired), and `422` for wrong batches, or with `MEDICINES_NOT_CHECKED` and the names in `errors.medicines`.

### POST /api/v1/orders/{order}/pack

Changes the status to `packed`. It attaches no barcode: that comes with the Packages module.

**Access:** staff session with `orders.dispense`. **Rate limit:** 60 per minute.

**Response `200`**: `data.order` is a saved order.

**Errors:** `401`, `403`, `404`, and `409` with `WRONG_STATUS` or `NOT_DISPENSED`.
