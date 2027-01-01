# Data and API

A design, not built yet. Code facts were checked on 1 January 2027.

## Tables

All of these exist: `user_types`, `users`, `permissions`, `user_type_permissions`, `user_tokens`, `auth_events`, `sessions`. New columns, in a new migration:

| Table | Column | For |
| --- | --- | --- |
| `users` | `status_changed_at` timestamp, nullable | "Inactive since 01/12/2026" |
| `users` | `version` unsigned integer, default 1 | Two people editing. Do not use `updated_at`: each sign in changes it. Riders keep the version in `rider_profiles` |
| `user_types` | `permissions_version` unsigned integer, default 1 | Two people changing a role |

- `users.email` is unique already. That index decides; turn a `UniqueConstraintViolationException` into the 422.
- MySQL compares email addresses without accents and letter case. `emailExists()` is right for "is it used?"
- **Never run `migrate:fresh`:** the local MySQL server is shared with other projects.
- Add `created_by` as the relation `addedBy` on `User`.

New values: `TokenPurpose::Invite` (`invite`), and in `AuthEventType`: `user_invited`, `user_type_changed`, `login_unblocked`, `permissions_changed`. `permissions_changed` has no account, so `user_id` is empty, and `details` holds the role.

## Endpoints

All under `/api/v1`, with `auth:sanctum`, `staff`, `throttle:api`. Limit the IDs with `whereUuid`. Writes also get `throttle:user-writes` (30 a minute, in `AppServiceProvider`), and the two that send email `throttle:user-invites` (10 a minute).

| Method | Path | Permission | Purpose |
| --- | --- | --- | --- |
| POST | `/users/search` | `users.manage` | List: `search`, `role`, `status`, `page`. A POST, so that names stay out of web addresses |
| POST | `/users` | `users.manage`, sends email | Add |
| GET | `/users/{user}` | `users.manage` | One user |
| PATCH | `/users/{user}` | `users.manage` | Edit, with `version` |
| POST | `/users/{user}/deactivate` | `users.manage` | Mark inactive, with `version` |
| POST | `/users/{user}/activate` | `users.manage`, sends email | Make active, with `version` |
| POST | `/users/{user}/invite` | `users.manage`, sends email | Send the link again |
| POST | `/users/{user}/unblock` | `users.manage` | Remove a sign in block |
| GET | `/roles` | `permissions.manage` | The four roles, number of users, what each can use |
| GET | `/roles/{role}` | `permissions.manage` | The grid of one role, with `version` |
| PUT | `/roles/{role}` | `permissions.manage` | Save the grid |
| POST | `/auth/invite/check`, `/auth/invite` | public, `throttle:password-reset` | Is the link good, and choose the first password |

`auth-module` names some of these `/user-types`. Use the ones here. The Add user form needs the names of the roles but not the grid: the three are fixed, so the website may know them.

```json
{ "version": 3, "modules": { "patients": ["view", "add", "edit", "export"], "reminders": ["view"] } }
```

Error codes, 409: `VERSION_CONFLICT`, `LAST_ADMINISTRATOR`, `WRONG_STATUS`.

## The permission grid

31 codes exist. This is what the boxes of screen 140 mean in the code today:

| Row | View | Add | Edit | Export | Codes without a box |
| --- | --- | --- | --- | --- | --- |
| Patients & customers | `patients.view` | `patients.edit` | `patients.edit` | `patients.export` | `patients.change_status`, `.link`, `.view_nhs_number`, `.import` |
| Reminders | `reminders.view` | `reminders.edit` | `reminders.edit` | | `reminders.settings` |
| GP requests | `gp_requests.view` | `gp_requests.edit` | `gp_requests.edit` | | `gp_requests.decide` |
| Orders | `orders.view` | `orders.edit` | `orders.edit` | | `orders.dispense` (also packs) |
| Medicines | `medicines.view` | `medicines.manage` | `medicines.manage` | | |
| Inventory | `inventory.view` | `inventory.edit` | `inventory.adjust` | | |
| Delivery requests, packages and lists | `deliveries.view`, `packages.view` | `deliveries.edit` | `deliveries.edit` | | |
| Schedule and riders | none of its own | `riders.manage`, `deliveries.assign` | the same | | `riders.reset_pin` |
| Failed deliveries and returns | `deliveries.view` | `deliveries.edit` | `deliveries.edit` | | |
| Delivery history | `deliveries.view` | | | | |
| Reports, Notifications | no code, not built | | | | |
| not drawn | | | | | `users.manage`, `permissions.manage`, `settings.manage`, `activity_logs.view` |

So the boxes cannot all be changed on their own. **Two boxes with the same code must not look independent.** See open points B4 and B5 before building.

`PermissionGrid` in `Users/Support/` holds this map. The list of codes without a box is shown to the Administrator as text below the grid (N), so that nobody believes the grid is complete.

Several routes need more than one code: patients of a medicine need `inventory.view` and `patients.view`, and lists of orders load surgeries with `patients.view`. Test the built pages with only one module ticked.

## Steps

**Lock order:** all active Administrators by ID, then the user. Use `DB::transaction(..., attempts: 3)`.

**Add**, in one transaction: save the user as `invited` with `created_by`, write `user_created`, then dispatch the job with `afterCommit()`.

**Invite job**, with only the user ID: in a transaction lock the user, check `invited`, `UserTokenRepository::replace($user, TokenPurpose::Invite, 72 * 60)`, write `user_invited`. Then `notifyNow()`. Put the token after `#` in the link, as `PasswordResetLink` does.

**Choose the first password:** as `PasswordResetService::reset()`, but the purpose is `Invite` and the status must be `invited`. `canUseWebPanel()` is false for an invited user, so it cannot be used here. Set the password, `active` and `status_changed_at`, mark the link used, write `user_activated`. Use `PasswordPolicy`, and the same refusal for every bad link.

**Edit:** lock, compare the version, check the last Administrator when the role or status changes, save, raise the version, then one event for each kind of change: `user_type_changed`, `user_updated`, `user_deactivated`. A new email address also cancels both kinds of links and calls `SessionRepository::endAll()`. An edit of an invited user's address sends a new invite.

**Mark inactive:** lock, check, save, `endAll()`, cancel both kinds of links, write the event.

**Save the grid:** lock the row in `user_types`, compare the version, work out the codes from the map, insert and delete only the difference, write `permissions_changed` with the codes added and removed.

## Changes in other modules

| Where | Now | Change |
| --- | --- | --- |
| `UserRepository` | no list | Put the staff queries in `Users/Repositories/StaffRepository`, started from `staff()` |
| `User` | nothing refuses deleting, unlike 23 other models | Add the `deleting` guard |
| `auth.js` store | permissions are read once for each page load | Read them again after a 403 |
| `navigation.js` | no Admin group | Group "Admin" with "Users & roles" |
| `PermissionTest` | fixed list for each role | Still right for a new installation |
| Migrations of later modules | add codes to roles | They must not give back a code that an Administrator removed: only insert codes that are new |

## Code to reuse

| For | Use |
| --- | --- |
| Email, save, locks | `UserRepository` |
| Links | `UserTokenRepository`, `PasswordResetService`, `PasswordPolicy` |
| The password page | `ResetPasswordPage.vue` and its parts |
| Ending sessions | `SessionRepository::endAll()` |
| Version, status and events together | `RiderService::change()` is the closest example |
| List, filters, pages | `FilteredList.vue`, `PageButtons.vue`, `stores/listFilters.js`, `LikeSearch`, `PageMeta` |
| Forms and questions | `useFormSubmit`, `useUnsavedChanges`, `ConfirmDialog.vue`, `ErrorBox.vue`, `FieldError.vue` |

SQLite ignores row locks. Test the last Administrator on MySQL too, in a separate database.
