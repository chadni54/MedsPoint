# Authentication

Registration, login and the signed-in user. See [API.md](../API.md) for headers and error formats.

### POST /api/v1/auth/register

Creates an account and signs it in.

**Access:** public. **Rate limit:** 5 per minute per IP address.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | yes | max 255 |
| `email` | string | yes | valid email, max 255, not already registered; saved in lowercase |
| `password` | string | yes | min 8 |
| `password_confirmation` | string | yes | same as `password` |

**Response `201`**

```json
{
  "success": true,
  "message": "Registration successful.",
  "data": {
    "user": {
      "id": 1,
      "name": "Example User",
      "email": "user@example.com",
      "email_verified": false,
      "created_at": "2026-12-31T09:00:51.000000Z"
    },
    "token": "<token>"
  }
}
```

**Errors:** `422` validation failed, `429` too many attempts.

### POST /api/v1/auth/login

Signs in and returns a new token.

**Access:** public. **Rate limit:** 5 per minute per email and IP address.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `email` | string | yes | valid email, max 255 |
| `password` | string | yes | |

**Response `200`**: `data` is the same as for register. The message is `Login successful.`

**Errors:** `422` validation failed, or wrong email or password (`errors.email` is `["Invalid credentials."]`), `429` too many attempts.

### GET /api/v1/auth/me

Returns the signed-in user.

**Access:** token. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "user": {
      "id": 1,
      "name": "Example User",
      "email": "user@example.com",
      "email_verified": false,
      "created_at": "2026-12-31T09:00:51.000000Z"
    }
  }
}
```

**Errors:** `401` no valid token.

### POST /api/v1/auth/logout

Deletes the token used for this request. Tokens on other devices keep working.

**Access:** token. **Rate limit:** 120 per minute.

**Response `200`**

```json
{ "success": true, "message": "Logout successful.", "data": {} }
```

**Errors:** `401` no valid token.
