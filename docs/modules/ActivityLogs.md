# Activity logs

Who did what, and when. Every module writes here, and nobody can change or delete an entry. See [API.md](../API.md) for the session cookie, headers and error formats, and [decision 0002](../decisions/0002-one-table-for-activity-logs.md) for how it works.

- **One action is one entry**, also when a module saves several changes for it. Two exceptions: an edit of a user that changes the details, the role and the status gives one entry for each, and assigning several deliveries to a rider gives one for each delivery.
- **Values:** `before` and `after` are shown only for the fields in `ActivityFields`. For every other field `is_hidden` is `true`, and the log says only that it changed. It never has a name, address, contact detail or medicine of a patient, a note, a password or a PIN.
- **Medspoint:** `user_name` "Medspoint" without a role is something that the system did alone, such as sending a reminder. "Unknown user" is a failed login with an address that no user has. The typed address is not kept.
- `user_name` and `role` are those of that moment.
- **Not in the log:** who only opened or searched something, ticks while dispensing, reminders that an order or GP request creates or ends, the IP address (it is in `auth_events`), and everything from before this module existed.

The numbers used here come from `backend/config/activity_logs.php`.

### POST /api/v1/activity-logs/search

Lists entries, newest first, 25 on a page. It is a `POST` so that a typed name is not in the web address or the server's access log.

**Access:** staff session with `activity_logs.view`. **Rate limit:** 120 per minute.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `search` | string | no | max 120. Part of the user name or record |
| `user_id` | string | no | a user ID, or `system` for what Medspoint did |
| `module` | string | no | a code from filters |
| `action` | string | no | a code from filters |
| `days` | integer | no | `1`, `7`, `30` or `365` UK days, today included. `7` without it |
| `page` | integer | no | from 1 |

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "entries": [
      {
        "id": 214,
        "occurred_at": "2027-01-04T11:40:00+00:00",
        "user_name": "Grace Cole",
        "role": "Administrator",
        "module": "Users and roles",
        "action": "Changed role",
        "record": { "label": "Tom Reeves", "type": "user", "id": "019b7400-0000-7000-8000-000000000050" }
      }
    ],
    "meta": { "page": 1, "per_page": 25, "total": 1, "last_page": 1 }
  }
}
```

`record` is `null` without one. Its `type` and `id` can be `null`, as for an export of patients.

**Errors:** `401`, `403`, `422`.

### GET /api/v1/activity-logs/filters

Returns the choices for the filters.

**Access:** staff session with `activity_logs.view`. **Rate limit:** 120 per minute.

**Response `200`:** `data.users` with `id` and `name`, Medspoint first and inactive users and riders included, and `data.modules` with `code`, `name` and `actions`, each with `code` and `name`.

**Errors:** `401`, `403`.

### GET /api/v1/activity-logs/{entry}

Returns one entry with its changes.

**Access:** staff session with `activity_logs.view`. **Rate limit:** 120 per minute.

**Response `200`:** `data.entry` as in the list, also with `changes`, which can be empty:

```json
[
  { "field": "Role", "before": "Pharmacy staff", "after": "Dispatcher", "is_hidden": false },
  { "field": "Address", "before": null, "after": null, "is_hidden": true }
]
```

**Errors:** `401`, `403`, `404`.
