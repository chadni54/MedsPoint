# Medicines

A small list that staff choose from on a GP request. It has no stock: the later Medicines and Inventory work extends it. See [API.md](../API.md) for the session cookie, headers and error formats.

A medicine is made inactive, never deleted. Requests hold a copy of the name, strength and unit, so a change here does not change them.

### GET /api/v1/medicines

Returns every medicine in order of name, inactive ones included. It has no pages.

**Access:** staff session with `gp_requests.view`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "medicines": [
      { "id": "019b7400-0000-7000-8000-000000000010", "name": "Omeprazole", "strength": "20 mg", "unit": "capsules", "is_active": true }
    ]
  }
}
```

`strength` is an empty string when the medicine has none.

**Errors:** `401`, `403`.

### POST /api/v1/medicines

Adds a medicine.

**Access:** staff session with `settings.manage`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | yes | max 150 |
| `strength` | string | no | max 50 |
| `unit` | string | yes | `tablets`, `capsules`, `sachets`, `inhalers`, `patches`, `suppositories`, `injections`, `packs`, `ml` or `g` |
| `is_active` | boolean | no | `true` without it |

**Response `201`**: `data.medicine`, as in the list.

**Errors:** `401`, `403`, `422`. The same name, strength and unit is refused with `errors.name`, whatever the letter case and spaces.

### PATCH /api/v1/medicines/{medicine}

Changes the fields that are sent. The fields and rules are the same as for adding one.

**Access:** staff session with `settings.manage`. **Rate limit:** 120 per minute.

**Response `200`**: `data.medicine`, as in the list.

**Errors:** `401`, `403`, `404`, `422`.
