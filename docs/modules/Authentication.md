# Authentication

Staff sign in, password reset, and the signed-in user's own profile and password. See [API.md](../API.md) for the session cookie, headers and error formats.

Not built yet: staff users and invites, and rider sign in.

The numbers below come from `backend/config/authentication.php`.

### POST /api/v1/auth/login

Signs a staff member in and starts a session. The session cookie is set in the response.

**Access:** public, only from the website's own address. **Limits:**

- 5 wrong passwords in a row block the account for 15 minutes. The answer does not change.
- 20 failed sign ins from one network address in 15 minutes refuse that address for 15 minutes. IPv6 addresses count by their /64 network.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `email` | string | yes | valid email, max 254, any letter case |
| `password` | string | yes | max 128 |
| `remember` | boolean | no | `true` keeps the session for 7 days. Otherwise it ends after 30 minutes with no requests |

**Response `200`**

```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "user": {
      "id": "019b7400-0000-7000-8000-000000000000",
      "full_name": "Example User",
      "email": "user@example.com",
      "phone": "020 7946 0000",
      "user_type": { "code": "pharmacy_staff", "name": "Pharmacy staff" },
      "permissions": ["patients.view", "riders.manage"]
    }
  }
}
```

`phone` is `null` when there is none.

**Errors**

- `401`, `code` `INVALID_CREDENTIALS`: `Email or password is incorrect. Please try again.` It is the same for a wrong password, an unknown email, an inactive, invited or blocked account, and a rider. It always takes at least half a second, so that the speed shows nothing either.
- `403` the request did not come from the website.
- `419` missing or old CSRF token.
- `422` validation failed.
- `429` too many failures from this address.

### POST /api/v1/auth/forgot-password

Sends a password reset link by email. The answer is the same whether or not an account exists.

**Access:** public. **Limits:** 1 per minute and 5 per hour for each email. 30 password reset requests per 15 minutes per IP address, shared by the three endpoints.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `email` | string | yes | valid email, max 254 |

**Response `200`**

```json
{
  "success": true,
  "message": "If an account exists for user@example.com, we have sent a password reset link to it.",
  "data": {}
}
```

**Errors:** `419`, `422` validation failed, `429` too many requests.

The email is sent by the queue worker. It opens `/auth/reset-password#token=<token>` on the website. The link works once and for 60 minutes, and a newer link cancels it.

### POST /api/v1/auth/reset-password/check

Tells whether a reset link still works, without using it.

**Access:** public. **Rate limit:** shared, see forgot-password.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `token` | string | yes | max 255 |

**Response `200`**

```json
{ "success": true, "message": "", "data": {} }
```

**Errors:** `422` with `code` `LINK_INVALID`: `This link no longer works. Request a new one.` Also `419`, `422` validation failed and `429`.

### POST /api/v1/auth/reset-password

Sets a new password, removes any sign in block and ends all of the user's sessions. The user then signs in with the new password. An email tells them that it changed.

**Access:** public, with a link token. **Rate limit:** shared, see forgot-password.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `token` | string | yes | max 255 |
| `password` | string | yes | min 8, max 128, not the current password, not on the leaked password list |
| `password_confirmation` | string | yes | same as `password` |

**Response `200`**

```json
{
  "success": true,
  "message": "Your password has been changed. Log in with your new password.",
  "data": {}
}
```

**Errors:** `422` with `code` `LINK_INVALID`, or validation failed. A refused password does not use up the link. Also `419` and `429`.

### GET /api/v1/auth/me

Returns the signed-in user. The user type and permissions are read from the database on every request.

**Access:** staff session. **Rate limit:** 120 per minute.

**Response `200`**: `data` is the same as for login. The message is empty.

**Errors:** `401` no session, the session ended, or the account was made inactive.

### PATCH /api/v1/auth/me

Changes the signed-in user's own name and phone. Any other field, such as `email` or `user_type`, is ignored. A change is recorded in `auth_events` with the old and new values.

**Access:** staff session. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `full_name` | string | yes | max 120 |
| `phone` | string or null | no | 7 to 20 characters: digits, spaces, `(`, `)`, `-`, and `+` at the start. Empty removes it. Left out, it does not change |

**Response `200`**: `data` is the same as for login. The message is `Profile saved.`

**Errors:** `401` not signed in, `419` missing or old CSRF token, `422` validation failed.

### POST /api/v1/auth/change-password

Changes the signed-in user's password. This session stays, with a new session cookie. The user's other sessions end and any open password reset link stops working. An email tells the user that the password changed.

**Access:** staff session. **Rate limit:** 120 per minute. After 5 wrong current passwords, the user is refused until 15 minutes after the first one.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `current_password` | string | yes | the user's current password, max 128 |
| `password` | string | yes | min 8, max 128, not the current password, not on the leaked password list |
| `password_confirmation` | string | yes | same as `password` |

**Response `200`**

```json
{ "success": true, "message": "Your password has been changed.", "data": {} }
```

**Errors:** `401` not signed in, `419` missing or old CSRF token, `422` validation failed, `429` too many wrong current passwords. A wrong current password is a `422` with the message in `errors.current_password`.

### POST /api/v1/auth/logout

Ends this session on the server. Sessions in other browsers keep working.

**Access:** staff session. **Rate limit:** 120 per minute.

**Response `200`**

```json
{ "success": true, "message": "Logout successful.", "data": {} }
```

**Errors:** `401` not signed in, `419` missing or old CSRF token.
