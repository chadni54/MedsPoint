# Settings

Which messages Medspoint sends to patients. The other settings belong to their modules: [GP surgeries](Patients.md), [reminder settings](Reminders.md) and [forecast settings](Inventory.md). See [API.md](../API.md) for the session cookie, headers and error formats.

- Only messages that Medspoint really sends are listed. Now that is the reminder to order, by email. SMS and delivery messages are not built.
- A setting can stop a message, never force one: a patient who asked for no reminders still gets none.
- The setting is read when a message is sent, not when it is planned. A reminder that is due while email is off goes to staff, with `failure_reason` `switched_off`.

### GET /api/v1/settings/patient-messages

Returns the settings. `is_email_set_up` is `false` when the server has no mail account for reminders. The account itself is never in the answer.

**Access:** staff session with `settings.manage`. **Rate limit:** 120 per minute.

**Response `200`**

```json
{
  "success": true,
  "message": "",
  "data": {
    "version": 1,
    "is_email_set_up": true,
    "messages": [
      { "code": "reminder_to_order", "name": "Reminder to order", "sent_when": "On the days of the reminder settings, before the medicine runs out", "email": true }
    ],
    "updated_at": null,
    "updated_by": null
  }
}
```

**Errors:** `401`, `403`.

### PUT /api/v1/settings/patient-messages

Saves the settings. The old and new value are in the [activity logs](ActivityLogs.md).

**Access:** staff session with `settings.manage`. **Rate limit:** 30 per minute, together with changes of GP surgeries.

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `version` | integer | yes | the `version` that was read |
| `messages.reminder_to_order.email` | boolean | yes | another message or channel is refused |
| `confirm_nothing_sent` | boolean | no | `true` to switch a message off |

**Response `200`:** `message` "Settings saved", and the same data as above.

**Errors:** `401`, `403`, `422`, and `409` with `VERSION_CONFLICT`, or `CONFIRM_NOTHING_SENT` when patients would not get the message any more: ask the person, and send `confirm_nothing_sent` `true`.
