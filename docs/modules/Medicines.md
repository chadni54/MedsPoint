# Medicines

A small list that staff choose from on a GP request and an order, and the start of its stock. The stock itself, with batches and expiry dates, is in [Inventory](Inventory.md). See [API.md](../API.md) for the session cookie, headers and error formats.

A medicine is made inactive, never deleted. Requests and orders hold a copy of the name, strength and unit, and orders also of the product name and dosage form, so a change here does not change them.

Adding and editing are recorded in `medicine_events` with the person, the time, and the old and new values. No endpoint shows them yet.

`name` is the generic name, and `product_name` the name on the pack. Each product is a medicine of its own, with its own stock. For one patient, a GP request treats a brand and its generic as the same medicine.

### GET /api/v1/medicines

Returns every medicine in order of name, inactive ones included. It has no pages.

**Access:** staff session with `gp_requests.view`, `orders.edit` or `medicines.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "medicines": [
      { "id": "019b7400-0000-7000-8000-000000000010", "product_code": "MD-3001", "rxweb_product_ref": "RX-P1", "dmd_code": "319775004", "name": "Atorvastatin", "product_name": "Atorvastatin 20 mg tablets", "strength": "20 mg", "dosage_form": "tablet", "unit": "tablets", "pack_size": 28, "is_active": true, "stock_quantity": 3360, "created_at": "2027-01-01T10:00:00+00:00" }
    ]
  }
}
```

`rxweb_product_ref` and `dmd_code` are `null` when they are not known. Medicines from before 1 January 2027 may have an empty `product_name` or `strength`, and `null` for `dosage_form` and `pack_size`, until staff enter them. `stock_quantity` counts the `unit`, without expired batches.

**Errors:** `401`, `403`.

### GET /api/v1/medicines/{medicine}

**Access:** staff session with `medicines.view`. **Rate limit:** 120 per minute.

**Response `200`**: `data.medicine`, as in the list, with `added_by`: the name of the person, or `null` when it was not saved.

**Errors:** `401`, `403`, `404`.

### POST /api/v1/medicines

Adds a medicine. The server gives it a `product_code`, which never changes and is ignored in a request.

**Access:** staff session with `medicines.manage`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | yes | max 150 |
| `product_name` | string | yes | max 150, the name on the pack |
| `rxweb_product_ref` | string | no | max 50, saved in capitals, used by one medicine only. Empty or `null` when it is not known |
| `dmd_code` | string | no | 6 to 18 digits, used by one medicine only. Text, because JavaScript cannot hold 18 digits |
| `strength` | string | yes | max 50 |
| `dosage_form` | string | yes | `tablet`, `gastro_resistant_tablet`, `modified_release_tablet`, `capsule`, `gastro_resistant_capsule`, `modified_release_capsule`, `oral_solution`, `oral_suspension`, `powder`, `inhaler`, `patch`, `suppository`, `injection`, `cream`, `ointment`, `gel`, `drops`, `spray` or `other` |
| `unit` | string | yes | `tablets`, `capsules`, `sachets`, `inhalers`, `patches`, `suppositories`, `injections`, `packs`, `ml` or `g`. It must fit the dosage form: a tablet is not counted in `ml`. `packs` always fits |
| `pack_size` | integer | yes | 1 to 10000, how many of the unit are in one pack |
| `is_active` | boolean | no | `true` without it |

**Response `201`**: `data.medicine`, as in the list.

**Errors:** `401`, `403`, `422`. The same name, product name, strength, dosage form, unit and pack size is refused with `errors.name`, whatever the letter case and spaces. So is a medicine that is in the list with some of these missing. A used reference is refused with `errors.rxweb_product_ref` or `errors.dmd_code`, and a unit that does not fit with `errors.unit`.

### PATCH /api/v1/medicines/{medicine}

Changes the fields that are sent. It does not change the stock. The unit and the strength cannot change once the medicine has a stock history, an order or a GP request. The pack size cannot change while there is stock. Another spelling of the strength, such as `20mg` for `20 mg`, is allowed. The fields and rules are the same as for adding one.

**Access:** staff session with `medicines.manage`. **Rate limit:** 120 per minute.

**Response `200`**: `data.medicine`, as in the list.

**Errors:** `401`, `403`, `404`, `422`.
