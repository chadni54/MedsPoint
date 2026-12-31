---
name: api-docs
description: Write or update the MedsPoint backend API documentation in docs/API.md and docs/modules/. Use whenever an API endpoint is added, changed, renamed or removed in backend/ (routes, controllers, form requests, resources, middleware or rate limits), even if the user does not mention documentation, and when the user asks to document an API.
---

# API documentation

Every backend endpoint is documented in the same change that adds or edits it.

## Where it goes

- `docs/modules/<Domain>.md`: the endpoints of `backend/app/Domains/<Domain>/`. One file per domain.
- `docs/API.md`: rules shared by all endpoints, the module list, and endpoints outside any domain.

## Steps

1. List the routes: `php artisan route:list --path=api --except-vendor` (run in `backend/`).
2. For each new or changed endpoint, read the code. Do not document from memory or guess:
   - `Routes/api.php`: method, path, auth and throttle middleware
   - `Requests/`: fields and validation rules
   - `Resources/` and the controller: response fields, message and status code
   - `Services/`: errors thrown, such as `ApiException` or `ValidationException`
   - `app/Providers/AppServiceProvider.php`: rate limit values
3. Create or update `docs/modules/<Domain>.md` using the template below.
4. For a new domain, add a row to the module list in `docs/API.md`.
5. For a removed or renamed endpoint, remove or rename its section.
6. Run `php artisan test --filter=ApiDocumentationTest` in `backend/`. It fails if a route has no section, or a section has no route.

## Template

The heading must be exactly `### METHOD /full/path`, with path parameters written as in the route (`{product}`). The test reads these headings. Use `PUT` and `PATCH` as separate sections only if both are registered.

````markdown
### POST /api/v1/products

Creates a product.

**Access:** token. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | yes | max 255 |

**Response `201`**

```json
{
  "success": true,
  "message": "Product created.",
  "data": { "product": { "id": 1, "name": "Example" } }
}
```

**Errors:** `401` no valid token, `422` validation failed.
````

- Leave out the field table when the endpoint takes no input. Label query parameters as "Query parameter" instead of "Field".
- List only errors specific to the endpoint, plus `401`, `403`, `404` and `422` where they apply. Their shapes are in `docs/API.md`.
- Use made-up example data. Never put real tokens, passwords or customer details in the docs.
- Write in short, simple English.
