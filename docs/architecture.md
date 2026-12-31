# Architecture

MedsPoint follows the same layout as AMS: a Laravel API and a separate Vue app in one repository.

## Backend (`backend/`)

- `app/Domains/<Name>/` holds one business module: Controllers, Requests, Services, Repositories, Models, Resources, Routes and so on.
- `app/Shared/` holds code used by every module, such as `ApiResponse`, `BaseRepository` and the API exception handler.
- A request flows Controller -> Service -> Repository -> Model. Controllers contain no business logic.

To add a module:

1. Create `app/Domains/<Name>/` with a `Routes/api.php`.
2. Add `<Name>` to `$domains` in `app/Providers/DomainServiceProvider.php`. Its routes are served under `/api/v1`.
3. Add tests in `tests/Feature/<Name>/`.
4. Document the endpoints in `docs/modules/<Name>.md` and list the module in [API.md](API.md). A test fails if an endpoint is missing.

Every response has the same shape:

```json
{ "success": true, "message": "", "data": {} }
{ "success": false, "message": "Validation Failed", "errors": {} }
```

## Frontend (`frontend/src/`)

- `modules/<name>/` holds one feature: components, pages, services and stores.
- `components/`, `composables/`, `layouts/` and `services/` are shared.
- `services/api.js` is the only Axios instance. Feature services import it.
- Routes are in `router/index.js`. Set `meta.requiresAuth` on pages that need a signed-in user.

## Authentication

Sanctum Bearer tokens. The Vue app keeps the token in `localStorage`; it expires after `SANCTUM_EXPIRATION` minutes.

Endpoints are documented in [API.md](API.md).
