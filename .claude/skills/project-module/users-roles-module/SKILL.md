---
name: users-roles-module
description: Requirements and build guide for the MedsPoint users and roles module (Users, roles, settings and activity logs wireframes, F15 and screens 131 to 141). Use whenever work touches the Users and roles page, Add or Edit user, staff accounts, invite links, marking a user inactive or active, the last Administrator, the Roles and permissions tab, the permission grid (view, add, edit, export) or what a role can use, in backend/ or frontend/, and when another module adds a permission code that an Administrator must be able to give or take away.
---

# Users and roles module

An Administrator gives each member of staff their own login and one role, and decides what each role can use. This module hands out access, so a mistake here opens every other module.

**In scope:** the Users page with search and filters, add, view and edit a staff user, the invite link, mark inactive and active, the Roles and permissions tab, and the permission grid of one role.

**Out of scope:** signing in, password reset, own profile and sessions (`auth-module`), riders and PINs (`riders-module`), showing the history (`activity-logs-module`), and new roles: the four user types are fixed.

## Sources

1. **"Medspoint - Users, roles, settings and activity logs wireframes.pdf"**, received on 1 January 2027: F15 and screens 131 to 141
2. `auth-module`: AUTH-26 to 33 and 38 to 41, the tables and permission codes. They come from SRS 01 and win on accounts, links and sessions. Where the wireframes differ, see open points

The USR IDs were made for this skill. "Role" on the screens is `user_type` in the code.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): USR-01 to USR-41, permissions, form fields, messages, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, endpoints, the permission grid, each step in order, code to reuse
- [references/screens.md](references/screens.md): screens F15 and 131 to 141, and cases that are not drawn
- [references/open-points.md](references/open-points.md): contradictions, security findings, questions for the user and client

## Workflow

1. **Find the USR IDs** the task covers. Name them in the plan and the final summary.
2. **Check what exists.** Look in `backend/app/Domains/Users/`, `backend/app/Domains/Authentication/` and `frontend/src/modules/users/`, then at "What can be built now".
3. **Check open-points.md.** If the task depends on an undecided point, ask the user before writing code, with the suggestion given there. B1 (invited or active) and B2 (what a dispatcher loses) come first. When a point is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model. Add `Users` to `DomainServiceProvider`. Users first, then the permission grid.
5. **Test** each USR ID in `backend/tests/Feature/Users/`, using the acceptance tests in requirements.md. Run the full suite, because every module checks permissions.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "N" are proposals that need approval. Keep their numbers in `config/users.php`.

## Rules that are easy to break

**Who may do what**
- `users.manage` for users, `permissions.manage` for the grid. Check the code, never "is administrator".
- Start every query from staff users, as `RiderRepository` starts from `riders()`. The ID of a rider answers 404 here, and a role can only be one of the three web types.
- `users.manage`, `permissions.manage`, `settings.manage` and `activity_logs.view` belong to Administrators only. The server refuses to give them to another role, or to take them from Administrators. Otherwise a role can raise itself, or nobody can repair the system.

**The last Administrator**
- The last active Administrator cannot be made inactive or get another role, also not through Edit user.
- Lock the rows of all active Administrators, in the order of their IDs, then count. With only one row locked, two Administrators can remove each other at the same moment.
- `invited` does not count as active.

**The permission grid**
- The server owns the list of boxes and the codes behind them. Refuse an unknown box. Never accept a permission code from the client.
- **Change only the codes that the grid shows.** 31 codes exist and the grid shows fewer. Deleting all rows of a role and inserting the ticked ones would silently remove `patients.view_nhs_number`, `orders.dispense` and others.
- Add, Edit and Export need View. Check it on the server.
- Record which codes were added and removed.

**Accounts**
- The Administrator never sets or sees a password, and the invite link is never in an answer, a log or the history.
- Send the invite with `notifyNow()` from a queued job that holds only the user ID. A queued notification leaves the plain token in the `jobs` table. See `PasswordResetService::sendLink()`.
- An invite has its own purpose. A reset link must not activate an account, and Forgot password must still do nothing for an invited user.
- A new email address is a new way in: cancel all open links, end the sessions, and tell the old and the new address.
- `user_type`, `status`, `email` and `created_by` are never mass assigned from the request. Use `validated()` and `UserRepository::save()`.
- Never delete a user: their past work points to them.

**Effect**
- The server reads the role and permissions on each request, so a change works at once. The website keeps its own copy until the page loads again: read `/auth/me` again after a 403 and after saving the own role.

## What can be built now

Checked on 1 January 2027. Do not create stand-in pages or sample rows for modules that do not exist yet.

| Needs | State | For | Without it |
| --- | --- | --- | --- |
| User types, permission codes, `can:` checks | built | everything | |
| `user_tokens`, `UserTokenRepository`, `SessionRepository`, `AuthEventRepository` | built | links, sessions, history | |
| Purpose `invite`, and a page to choose the first password | built | USR-11 to 14 | |
| Reports, Notifications | not built | their rows in the grid | Leave the rows out (USR-35) |
| Activity logs (`activity-logs-module`) | built | reading the history | |
| Rider app | not built | "Rider app only" | Text only |

**State:** built on 1 January 2027 in `backend/app/Domains/Users/` and `frontend/src/modules/users/`. Endpoints: `docs/modules/Users.md`. Left out: rows for Reports and Notifications, separate codes for Add and Edit, separate rows for the delivery pages, and a second step at sign in.

List what is left out in the summary, with its USR IDs.

## Adding a permission from another module

1. Add the code in a migration, as `auth-module` describes.
2. Decide which box of the grid gives it, and add it to the map in `Users/Support/PermissionGrid`. A code without a box must be in the list of hidden codes, with the reason.
3. A test compares the map and the list with the `permissions` table, so that no code is forgotten.
