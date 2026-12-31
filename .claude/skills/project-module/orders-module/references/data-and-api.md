# Data and API

**Everything here is proposed.** The wireframes give no tables or endpoints. The design follows the `patients-module` and `gp-requests-module` skills, so that the modules fit together. Read [open-points.md](open-points.md) before creating migrations or endpoints.

## Tables

**`orders`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `order_number` | integer | unique. The code is made from it, and lists sort by it |
| `order_code` | varchar(20) | unique, created by the system, such as ORD-1256 |
| `patient_id` | uuid | required, FK `patients.id` |
| `rxweb_order_ref` | varchar(30) | required, unique, trimmed and in capitals |
| `entry_way` | varchar(20) | `new_from_gp`, `gp_repeat`, `medspoint_repeat` |
| `source` | varchar(20) | see below |
| `gp_id` | uuid | FK `gps.id`, required for `new_from_gp` |
| `gp_request_id` | uuid | FK `gp_requests.id`, required for `medspoint_repeat`, empty otherwise. Unique, if B7 is approved |
| `prescription_date` | date | required |
| `prescription_type` | varchar(10) | `one_off`, `repeat`, `erd`. A copy, so later changes to the patient do not alter it |
| `set_reminder` | boolean | always false for `erd` |
| `note` | varchar(500) | optional |
| `status` | varchar(20) | one of the six codes, default `received` |
| `dispensing_started_at`, `dispensing_started_by` | timestamptz, uuid | set by Start dispensing |
| `dispensed_at`, `dispensed_by` | timestamptz, uuid | set by Finish dispensing |
| `version` | integer | goes up by 1 on each save (OR-28) |
| `created_by` | uuid | required, FK `users.id` |
| `created_at`, `updated_at` | timestamptz | required. "Entered on" is `created_at` |

`source` for each way:

| `entry_way` | `source` | Label in the list |
| --- | --- | --- |
| `new_from_gp` | `new_from_gp` | New from GP |
| `gp_repeat` | `nhs_app`, `gp_surgery`, `gp_website`, `erd_batch` | NHS App, GP surgery or clinic, GP website, eRD batch |
| `medspoint_repeat` | `website`, `bewell_app`, `pharmacy_staff`, `reminder` | Website, BeWell app, Pharmacy staff, Reminder reply |

The last row uses the same codes as `gp_requests.source`. `reminder` is not in the wireframes (open point B9).

**`order_items`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `order_id` | uuid | required, FK |
| `medicine_id` | uuid | required, FK to the medicines list. The stock is read through it |
| `medicine_name`, `strength`, `form` | varchar(150), varchar(50), varchar(30) | copies. Strength can be empty, such as for an inhaler |
| `quantity`, `quantity_unit` | integer, varchar(20) | required, 1 or more, such as 30 tablets |
| `days_of_supply` | integer | required, 1 or more |
| `start_date` | date | required |
| `ends_on` | date | set by the server |
| `checked_at`, `checked_by` | timestamptz, uuid | set while dispensing, cleared when unticked |
| `stock_left` | integer | the stock right after Finish, for screen 68 |

The medicine, strength and form are unique together within an order. An empty strength needs care: a unique index treats two nulls as different.

**`order_events`** (only added to): `id` bigint, `order_id` FK required, `event` varchar(40), `details` JSON with old and new values, `done_by` FK `users.id` (empty when the system did it), `created_at`.

Events: `received`, `edited`, `dispensing_started`, `dispensing_finished`, `packed`, `out_for_delivery`, `delivered`, `delivery_failed`. The progress list reads from these. Do not put NHS numbers in `details`.

Stock, packages, deliveries and reminders belong to their own modules. Do not create those tables here. The delivery points to the order, not the other way round.

## Database rules

- An order, its items and its first event are saved in one transaction.
- `ends_on` is not before `start_date`.
- `gp_request_id` is set only when `entry_way` is `medspoint_repeat`.
- `dispensed_at` is required once the status is `packed` or later.
- Every status change uses `where status = ?` in the update itself, or a row lock. No rows updated means 409.
- Edits check `version` in the update itself. No rows updated means 409 `version_conflict`.
- Finish dispensing: lock the order, lock the stock rows in ID order, check the ticks and the stock, take the stock, set `stock_left` and `dispensed_at`, write the event. All or nothing.

**Indexes**: `orders` on `status` with `created_at`, `patient_id`, `source`, `created_at`; `order_items` on `order_id`, `medicine_id`, `ends_on`.

## Endpoints

All under `/api/v1`, for signed-in web users with the permission shown.

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/orders/search` | `orders.view` | List with tab, search, filters, page and the count for each tab. Can be filtered by patient |
| POST | `/orders` | `orders.edit` | Enter an order |
| GET | `/orders/{id}` | `orders.view` | Details, stock and progress |
| PATCH | `/orders/{id}` | `orders.edit` | Edit while received |
| POST | `/orders/{id}/start-dispensing` | `orders.dispense` | Check the stock and start |
| PUT | `/orders/{id}/checks` | `orders.dispense` | Save which medicines are checked |
| POST | `/orders/{id}/finish-dispensing` | `orders.dispense` | Check everything again, take the stock |

- The form gets approved GP requests from the GP requests module, filtered by patient.
- There is no endpoint for packed, out for delivery, delivered or failed. Other modules call the service.
- Do not add a cancel or delete endpoint (open point B4).

**Which statuses each action accepts**

| Action | Statuses |
| --- | --- |
| PATCH | `received` |
| start-dispensing | `received`, with enough stock for every medicine |
| checks | `dispensing`, not finished yet |
| finish-dispensing | `dispensing`, not finished yet, every medicine checked |
| packed (service) | `dispensing`, with `dispensed_at` set |
| out for delivery (service) | `packed`, `failed` |
| delivered, failed (service) | `out_for_delivery` |

**Enter an order**, in the snake_case of the current code (open point A3):

```json
{
  "entry_way": "medspoint_repeat",
  "source": "pharmacy_staff",
  "patient_id": "3f0c1a52-4d0e-4c55-9a7e-0d2f6b1c7e01",
  "gp_request_id": "c1f7d9b4-7a33-4b8e-8f21-3e5a9d0b6c02",
  "rxweb_order_ref": "RX-ORD-7805",
  "prescription_date": "2026-12-22",
  "prescription_type": "repeat",
  "set_reminder": true,
  "note": null,
  "items": [
    { "medicine_id": "5b0c6a52-4d0e-4c55-9a7e-0d2f6b1c7e03", "quantity": 30, "days_of_supply": 30, "start_date": "2026-12-23" }
  ]
}
```

Response 201: `id`, `order_code`, `status`, `version`.

**Errors**

| Case | Answer |
| --- | --- |
| Field errors, including a used RXWeb reference | 422, all errors together. Put the other order's ID, code and patient name in `errors` |
| The unique index refuses the reference | The same 422, not a 500 |
| Old `version` | 409 `version_conflict` |
| Wrong status, such as editing while dispensing | 409 `wrong_status` |
| Stock is short, at start or finish | 409 `not_enough_stock`, with the medicine, needed and in stock |
| Medicines not checked | 422 `medicines_not_checked`, with their names |

## Test data

- Use the test NHS numbers in the `patients-module` skill. The wireframe samples, such as 000 000 0025, fail the check.
- Use invented names and references. Never copy a real prescription from RXWeb.
