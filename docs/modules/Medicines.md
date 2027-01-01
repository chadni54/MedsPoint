# Medicines

A small list that staff choose from on a GP request and an order, and the start of its stock. The stock itself, with batches and expiry dates, is in [Inventory](Inventory.md). See [API.md](../API.md) for the session cookie, headers and error formats.

A medicine is made inactive, never deleted. Requests and orders hold a copy of the name, strength and unit, and orders also of the product name and dosage form, so a change here does not change them.

`name` is the generic name, and `product_name` the brand. Each product is a medicine of its own, with its own stock. For one patient, a GP request treats a brand and its generic as the same medicine.

### GET /api/v1/medicines

Returns every medicine in order of name, inactive ones included. It has no pages.

**Access:** staff session with `gp_requests.view`, `orders.edit` or `settings.manage`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "medicines": [
      { "id": "019b7400-0000-7000-8000-000000000010", "product_code": "MED-1001", "rxweb_product_ref": "RX-P1", "name": "Omeprazole", "product_name": "Losec", "strength": "20 mg", "dosage_form": "gastro_resistant_capsule", "unit": "capsules", "pack_size": 28, "is_active": true, "stock_quantity": 420 }
    ]
  }
}
```

`strength` and `product_name` are an empty string when the medicine has none. `rxweb_product_ref` is `null` when it is not known. `dosage_form` is `null` for medicines added before this field, until staff enter it. `stock_quantity` counts the `unit`, without expired batches. `pack_size` is `null` when it is not known.

**Errors:** `401`, `403`.

### POST /api/v1/medicines

Adds a medicine. The server gives it a `product_code`, which never changes and is ignored in a request.

**Access:** staff session with `settings.manage`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | yes | max 150 |
| `product_name` | string | no | max 150 |
| `rxweb_product_ref` | string | no | max 50, saved in capitals, used by one medicine only. Empty or `null` when it is not known |
| `strength` | string | no | max 50 |
| `dosage_form` | string | yes | `tablet`, `gastro_resistant_tablet`, `modified_release_tablet`, `capsule`, `gastro_resistant_capsule`, `modified_release_capsule`, `oral_solution`, `oral_suspension`, `powder`, `inhaler`, `patch`, `suppository`, `injection`, `cream`, `ointment`, `gel`, `drops`, `spray` or `other` |
| `unit` | string | yes | `tablets`, `capsules`, `sachets`, `inhalers`, `patches`, `suppositories`, `injections`, `packs`, `ml` or `g`. It must fit the dosage form: a tablet is not counted in `ml`. `packs` always fits |
| `pack_size` | integer | no | 1 to 10000, how many of the unit are in one pack, or `null` |
| `is_active` | boolean | no | `true` without it |

**Response `201`**: `data.medicine`, as in the list.

**Errors:** `401`, `403`, `422`. The same name, product name, strength, dosage form and unit is refused with `errors.name`, whatever the letter case and spaces. So is a medicine that is in the list without a dosage form. A used RXWeb reference is refused with `errors.rxweb_product_ref`, and a unit that does not fit with `errors.unit`.

### PATCH /api/v1/medicines/{medicine}

Changes the fields that are sent. It does not change the stock. The unit and the strength cannot change once the medicine has a stock history, an order or a GP request. Another spelling of the strength, such as `20mg` for `20 mg`, is allowed. The fields and rules are the same as for adding one.

**Access:** staff session with `settings.manage`. **Rate limit:** 120 per minute.

**Response `200`**: `data.medicine`, as in the list.

**Errors:** `401`, `403`, `404`, `422`.
