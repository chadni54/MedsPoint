---
name: auth-module
description: Requirements and build guide for the MedsPoint authentication module (SRS 01 and the V2 wireframes). Use whenever work touches sign in, logout, forgot or reset password, change password, My profile, user types, roles, permission codes, staff users and invites, rider ID and PIN sign in, PIN lock or reset, sessions and tokens, sign in blocking, or activity logs, in backend/ or frontend/, and when another module needs a permission check.
---

# Authentication module

Four user types sign in. Each user has exactly one.

| Code | Signs in to | With |
| --- | --- | --- |
| `administrator` | web admin panel | email and password |
| `pharmacy_staff` | web admin panel | email and password |
| `dispatcher` | web admin panel | email and password |
| `delivery_rider` | mobile app | rider ID and PIN |

Screens and build steps for staff users, invites and the permission grid are in `users-roles-module`, and for the log in `activity-logs-module`. The AUTH requirements here still apply to both.

Out of scope: self sign-up, Google sign in, SSO, Super Admin, and logins for patients or GPs.

## References

Read only what the task needs.

- [references/requirements.md](references/requirements.md): AUTH-01 to AUTH-42, permission codes, account statuses, messages, emails, security, acceptance tests
- [references/data-and-api.md](references/data-and-api.md): tables, events, endpoints
- [references/screens.md](references/screens.md): wireframe screens 01 to 05, and screens with no design
- [references/open-points.md](references/open-points.md): where the SRS and the code disagree, gaps in the SRS, questions for the client

## Workflow

1. **Find the AUTH IDs** the task covers. Name them in the plan and the final summary.
2. **Read the current code** in `backend/app/Domains/Authentication/`, `backend/app/Models/User.php`, `backend/app/Providers/AppServiceProvider.php` and `frontend/src/modules/authentication/`. The code started as a generic register and login, so do not assume it meets the SRS.
3. **Check open-points.md.** If the task depends on an undecided conflict, ask the user before writing code, with the recommendation given there. Ask only about conflicts that affect this task. When one is decided, record it in that file.
4. **Build** following `docs/architecture.md`: Controller -> Service -> Repository -> Model.
5. **Test** each AUTH ID in `backend/tests/Feature/Authentication/`, using the acceptance tests in requirements.md. Run the full suite.
6. **Finish** with the `api-docs` skill for changed endpoints and the `laravel-api-security-audit` skill.

Requirements marked "Proposed" still need client approval. Build them as written, but keep their numbers (times, limits, PIN length, password length) in one config file so that they can change easily.

## Rules that are easy to break

**Do not reveal which accounts exist**
- Wrong password, unknown email, inactive or invited user, rider on the web login, and blocked account all get the same status and message. Run a hash check for unknown emails too, so response time does not give it away.
- Forgot password answers the same for every email. Queue the email, and apply the resend limit to the typed email whether or not it has an account.

**Access**
- Check the permission code on the server, never the user type: `patients.export`, not "is administrator". Hiding a menu item is not a check.
- Read the user type and permissions from the database on each request, not from the token, so changes apply at the next request (AUTH-32).
- Riders have no permission codes. Staff endpoints refuse riders, and rider endpoints refuse staff.
- A rider with `must_change_pin` can only change the PIN, read their own profile or log out.

**Sessions**
- End all of a user's sessions on password reset, PIN reset and deactivation.
- Sanctum's `expiration` applies on top of each token's `expires_at`. The current 720 minutes would cut "Remember me" short of 7 days.
- Sanctum has no idle timeout. For the 30 minute rule, compare `last_used_at` in `Sanctum::authenticateAccessTokensUsing()`, which runs before Sanctum updates that value.

**Secrets**
- Store passwords and PINs as Argon2id hashes, and link and session tokens as hashes. Laravel's default is bcrypt.
- Never put a password, PIN or token in a log, an `auth_events` row or an email. The reset and invite links are the only exception.
- A temporary PIN is returned once, in the response that creates it.

**Data**
- Never delete a user. Set `status` to `inactive`.
- Create the rider's `users` and `rider_profiles` rows in one transaction.
- Lock the rows when checking for the last active administrator, using a link, or counting failed tries, so that two requests at once cannot get past the rule.
- Write the `auth_events` row in the same service method as the action.

## Adding permissions for another module

Add its codes to `permissions` and `user_type_permissions` in a new migration, using the values in that module's SRS. Name them `<module>.<action>`. Check the code on each route, and test one allowed and one refused user type.
