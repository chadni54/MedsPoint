# MedsPoint API

Local base URL: `http://medspoint-api.test`. Endpoints are under `/api/v1`.

## Modules

| Module | Documentation |
| --- | --- |
| Authentication | [modules/Authentication.md](modules/Authentication.md) |

## Requests

Send these headers:

```
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>
```

`Authorization` is needed only where Access is "token". Get a token from [login or register](modules/Authentication.md). It expires after `SANCTUM_EXPIRATION` minutes (720 by default).

## Responses

Success:

```json
{ "success": true, "message": "", "data": {} }
```

Error. `errors` appears only for validation errors, and `code` only for some errors:

```json
{ "success": false, "message": "Validation Failed", "errors": { "email": ["The email field is required."] } }
```

| Status | Meaning |
| --- | --- |
| `401` | No valid token. `code` is `UNAUTHENTICATED`. |
| `403` | Signed in, but not allowed. |
| `404` | Not found. |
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
