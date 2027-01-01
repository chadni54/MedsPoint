# Users

Administrators add the staff who use the admin panel, and choose what each role can do. Riders are users too, but they are managed in [Riders](Riders.md). See [API.md](../API.md) for the session cookie, headers and error formats.

The numbers used here come from `backend/config/users.php`.

## Rules for every endpoint here

- **Staff only:** the ID of a rider gives `404`.
- **Invite:** nobody types a password for somebody else. A new user gets an email with a link, which works once and for 72 hours. Until the password is chosen, the status is `invited`.
- **The last Administrator:** a change that leaves no active Administrator gives `409` with `code` `LAST_ADMINISTRATOR`.
- **Version:** every change sends the `version` that the person saw. An older one gives `409` with `code` `VERSION_CONFLICT`: load the record again.
- **Users are never deleted.** Each change is kept in `auth_events` and in the [activity logs](ActivityLogs.md).
- **Limits:** 120 requests per minute for each person. Changes are also limited to 30 per minute together, and the endpoints that send an invite to 10.
- **Common errors:** `401` no session, `403` no permission, `404` unknown ID, `419` old CSRF token, `422` validation failed, `429` too many requests.

"Saved user" below means:

```json
{
  "user": {
    "id": "019b7400-0000-7000-8000-000000000050",
    "full_name": "Tom Reeves",
    "email": "tom.reeves@example.com",
    "role": { "code": "dispatcher", "name": "Dispatcher" },
    "status": "invited",
    "status_changed_at": "2027-01-02T09:00:00+00:00",
    "sign_in_blocked_until": null,
    "added_by": "Grace Cole",
    "created_at": "2027-01-02T09:00:00+00:00",
    "version": 1
  },
  "can_use": ["Patients & customers", "Packages and deliveries"],
  "invite_works_until": "2027-01-05T09:00:00+00:00"
}
```

- `role.code` is `administrator`, `pharmacy_staff` or `dispatcher`.
- `status` is `invited`, `active` or `inactive`.
- `can_use` has the modules of the role.
- `invite_works_until` is `null` without an open link. The queue worker sends the email, so a new link can take a moment to show.

## Invite link

### POST /api/v1/auth/invite/check

Tells whether an invite link still works, without using it. The email opens `/auth/invite#token=<token>` on the website.

**Access:** public. **Rate limit:** shared with [forgot-password](Authentication.md).

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `token` | string | yes | max 255 |

**Response `200`:** no data.

**Errors:** `422` with `code` `LINK_INVALID`: `This link no longer works. Ask an Administrator for a new one.` Also `419`, `422` validation failed and `429`.

### POST /api/v1/auth/invite

Saves the first password and makes the user active. The user then logs in with it.

**Access:** public, with a link token. **Rate limit:** shared with [forgot-password](Authentication.md).

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `token` | string | yes | max 255 |
| `password` | string | yes | min 8, max 128, not on the leaked password list, and not the old one of a user who was inactive |
| `password_confirmation` | string | yes | same as `password` |

**Response `200`:** `message` "Your password is saved. Log in with it."

**Errors:** `422` with `code` `LINK_INVALID`, or validation failed. A refused password does not use up the link. Also `419` and `429`.

## Users

### POST /api/v1/users/search

Lists staff users, 25 on a page. It is a `POST` so that a typed name or address is not in the web address or the server's access log.

**Access:** staff session with `users.manage`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `search` | string | no | max 120. Part of the name or email address |
| `role` | string | no | a role code |
| `status` | string | no | `invited`, `active` or `inactive` |
| `page` | integer | no | from 1 |

**Response `200`:** `data.users` with `id`, `full_name`, `email`, `role` and `status`, `data.total_users` (all staff users, whatever the filters), and `data.meta`.

**Errors:** `401`, `403`, `422`.

### POST /api/v1/users

Adds a user and sends the invite.

**Access:** staff session with `users.manage`. **Rate limit:** 10 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `full_name` | string | yes | max 120 |
| `email` | string | yes | an email address that no user has, max 254 |
| `role` | string | yes | a role code |

**Response `201`:** `message` "Tom Reeves is added", and the saved user.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/users/{user}

Returns one user.

**Access:** staff session with `users.manage`. **Rate limit:** 120 per minute.

**Response `200`:** the saved user.

**Errors:** `401`, `403`, `404`.

### PATCH /api/v1/users/{user}

Edits a user. Send every field. An inactive user must be made active first.

- **Another email address:** the user is logged out everywhere, and both addresses get an email. An invited user gets a new link at the new address, and the old link stops working.
- **Another role** counts from the next request.

**Access:** staff session with `users.manage`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `full_name`, `email`, `role` | string | yes | as for a new user |
| `status` | string | no | `active` or `inactive`. Leave it out for an invited user |

**Response `200`:** `message` "Tom Reeves is saved", and the saved user.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT`, `WRONG_STATUS` or `LAST_ADMINISTRATOR`, `422`.

### POST /api/v1/users/{user}/deactivate

Makes a user inactive, ends their sessions and cancels open links.

**Access:** staff session with `users.manage`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |

**Response `200`:** `message` "Tom Reeves is inactive", and the saved user.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT`, `WRONG_STATUS` or `LAST_ADMINISTRATOR`, `422`.

### POST /api/v1/users/{user}/activate

Invites an inactive user again. The status becomes `invited`, and `active` after a new password is chosen.

**Access:** staff session with `users.manage`. **Rate limit:** 10 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |

**Response `200`:** `message` "Tom Reeves is invited again", and the saved user.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT` or `WRONG_STATUS`, `422`.

### POST /api/v1/users/{user}/invite

Sends an invited user a new link. The old one stops working. It has no fields.

**Access:** staff session with `users.manage`. **Rate limit:** 10 per minute.

**Response `200`:** `message` "A new link is sent to Tom Reeves", and the saved user.

**Errors:** `401`, `403`, `404`, `409` `WRONG_STATUS`.

### POST /api/v1/users/{user}/unblock

Removes the block after too many wrong passwords. It has no fields.

**Access:** staff session with `users.manage`. **Rate limit:** 30 per minute.

**Response `200`:** `message` "Tom Reeves can log in again", and the saved user.

**Errors:** `401`, `403`, `404`.

## Roles

The roles are fixed. Riders have no role here, because they do not use the admin panel: `delivery_rider` is in the list, and its own page gives `404`.

### GET /api/v1/roles

Lists the roles.

**Access:** staff session with `permissions.manage`. **Rate limit:** 120 per minute.

**Response `200`:** `data.roles` with `code`, `name`, `users` (inactive ones too), `can_use` and `is_editable`.

**Errors:** `401`, `403`.

### GET /api/v1/roles/{role}

Returns the boxes of one role.

**Access:** staff session with `permissions.manage`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "role": {
      "code": "dispatcher",
      "name": "Dispatcher",
      "version": 1,
      "users": 2,
      "modules": [
        { "code": "patients", "name": "Patients & customers", "actions": ["view", "add", "edit", "export"], "allowed": ["view"], "linked": [["add", "edit"]] }
      ],
      "other_rights": ["Record the GP decision"]
    }
  }
}
```

- `actions` are the boxes that the module has, and `allowed` the ticked ones.
- The actions of one group in `linked` can only be ticked together, because they are one permission.
- `other_rights` has permissions without a box. They cannot be changed here.

**Errors:** `401`, `403`, `404`.

### PUT /api/v1/roles/{role}

Saves the boxes of one role. They count from the next request of each user. Permissions without a box stay as they are, so an Administrator always keeps the pages for users, permissions, settings and activity logs.

**Access:** staff session with `permissions.manage`. **Rate limit:** 30 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `modules` | object | yes | every module code of the role, each with a list of ticked actions. Any other action than `view` needs `view` |

**Response `200`:** `message` "Permissions are saved for Dispatcher", and `data.role` as above.

**Errors:** `401`, `403`, `404`, `409` `VERSION_CONFLICT`, `422`.
