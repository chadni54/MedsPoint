# Web authentication design (part 1)

Status: approved 31 December 2026. Requirements: `.claude/skills/project-module/auth-module/`.

## Why

Pharmacy staff need a safe way into the admin panel, and later modules need user types and permission checks to build on. The generic register and login does not meet SRS 01.

## Goals

- Wireframe screens 01 to 05 working end to end: AUTH-01 to 15, 33, 36, 37, and the parts of 31, 32, 39, 41 and 42 they rely on.
- User types, permission codes, activity records.

## Not in this part

Staff users and invites, My profile, Change password, permission editing, Activity logs screen, riders and PINs. They have no designs yet.

## Must not happen

- An answer that shows whether an account exists.
- A password or token in a log, an activity record or the jobs table.

## Constraints

Laravel 12, Sanctum, MySQL, Vue 3. No new packages. Controller -> Service -> Repository -> Model. `ApiResponse` shape, snake_case. All numbers in `config/authentication.php`.

## Approaches for the web session

| Approach | Trade-off |
| --- | --- |
| **Sanctum cookie session (chosen)** | Scripts cannot read it, and CSRF is built in. Website and API must share a parent domain |
| Bearer token in `localStorage` (old code) | Works across any domains. One script injection steals the session |
| Custom `user_sessions` table (SRS) | Matches the SRS exactly. Means writing and maintaining our own session security |

## Design

- **Sessions:** Laravel's `sessions` table. A middleware checks, on every request, that the user is active and of a web type, and enforces 30 idle minutes, or 7 days in total with "Remember me". Laravel's own remember cookie is not used, because the server does not expire it.
- **Sign in:** one 401 message for every refusal. A password hash is computed even when there is no account. The user row is locked while tries are counted. Failures are also counted per network address.
- **Reset:** the request queues a job for every email, so timing is equal. The job creates the token, so the plain token is never stored. The link carries the token after `#`, which browsers do not send to servers. `user_tokens` holds SHA-256 hashes and will also serve invites.
- **Leaked passwords:** Laravel's `NotPwnedVerifier` with a 3 second limit, called only after the link is found valid. If the service is down, the password is accepted.
- **Permissions:** codes in the database, read on each request through Laravel's Gate, so routes use `can:patients.export`.
- **First Administrator:** `php artisan medspoint:create-admin`, refused once an active Administrator exists.

## Left to the builder

Placeholder logo and picture, a plain Dashboard page, colours from the current theme.
