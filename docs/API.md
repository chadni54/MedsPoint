# MedsPoint API

Local base URL: `http://medspoint-api.test`. Endpoints are under `/api/v1`.

## Modules

| Module | Documentation |
| --- | --- |
| Authentication | [modules/Authentication.md](modules/Authentication.md) |
| Patients | [modules/Patients.md](modules/Patients.md) |
| GP requests | [modules/GpRequests.md](modules/GpRequests.md) |
| Orders | [modules/Orders.md](modules/Orders.md) |
| Packages | [modules/Packages.md](modules/Packages.md) |
| Deliveries | [modules/Deliveries.md](modules/Deliveries.md) |
| Delivery lists | [modules/DeliveryLists.md](modules/DeliveryLists.md) |
| Schedule | [modules/Schedule.md](modules/Schedule.md) |
| Failed deliveries | [modules/FailedDeliveries.md](modules/FailedDeliveries.md) |
| Returns | [modules/Returns.md](modules/Returns.md) |
| Delivery history | [modules/DeliveryHistory.md](modules/DeliveryHistory.md) |
| Riders | [modules/Riders.md](modules/Riders.md) |
| Reminders | [modules/Reminders.md](modules/Reminders.md) |
| Medicines | [modules/Medicines.md](modules/Medicines.md) |
| Inventory | [modules/Inventory.md](modules/Inventory.md) |
| Users | [modules/Users.md](modules/Users.md) |
| Settings | [modules/Settings.md](modules/Settings.md) |
| Activity logs | [modules/ActivityLogs.md](modules/ActivityLogs.md) |

## Requests

Send these headers:

```
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: <value of the XSRF-TOKEN cookie, URL decoded>
```

Staff use a session cookie, which scripts cannot read. Send cookies with every request (`withCredentials` in Axios).

1. Before the first `POST`, `PUT`, `PATCH` or `DELETE`, call `GET /sanctum/csrf-cookie`. It sets the `XSRF-TOKEN` cookie.
2. Send that value in `X-XSRF-TOKEN` on requests that change data. Axios does this by itself. If the answer is `419`, get a new cookie and try again.
3. [Log in](modules/Authentication.md).

This works only from the addresses in `CORS_ALLOWED_ORIGINS`. "Staff session" under Access means that a signed-in staff member is needed.

## Responses

Success:

```json
{ "success": true, "message": "", "data": {} }
```

Error. `errors` appears for validation errors and some conflicts, and `code` only for some errors:

```json
{ "success": false, "message": "Validation Failed", "errors": { "email": ["The email field is required."] } }
```

| Status | Meaning |
| --- | --- |
| `401` | Not signed in, or the session ended: `code` is `UNAUTHENTICATED`. Wrong sign in details: `INVALID_CREDENTIALS`. |
| `403` | Signed in, but not allowed. |
| `404` | Not found. |
| `409` | Conflict with the saved data. See `code`. |
| `419` | The CSRF token is missing or old. |
| `422` | Validation failed. See `errors`. |
| `429` | Too many requests. Wait the number of seconds in the `Retry-After` header. |
| `500` | Server error. |

## General endpoints

### GET /api

Returns the API name and version.

**Access:** public.

**Response `200`**

```json
{
  "success": true,
  "message": "MedsPoint API",
  "data": { "name": "MedsPoint", "version": "v1" }
}
```

### GET /api/v1/health

Checks that the API is running.

**Access:** public.

**Response `200`**

```json
{
  "success": true,
  "message": "API v1 is healthy",
  "data": { "status": "ok", "timestamp": "2026-12-31T09:00:50+00:00" }
}
```
