# Web Authentication Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Staff sign in, stay signed in safely, and reset a forgotten password, using wireframe screens 01 to 05.

**Architecture:** Sanctum cookie sessions in the `sessions` table, with one middleware enforcing status and time limits. Reset links are created in a queued job and stored as hashes. Permission codes are checked through Gate.

**Tech Stack:** Laravel 12, Sanctum 4, MySQL (SQLite in tests), Vue 3, Pinia, Tailwind 4.

**Spec:** `docs/superpowers/specs/2026-12-31-web-authentication-design.md`

## Global Constraints

- No new packages. Messages are word for word from the auth-module `requirements.md`.
- 5 tries, 15 minute block; 20 failures per address in 15 minutes; 30 idle minutes; 7 days remembered; link 60 minutes, once; resend 1 a minute, 5 an hour; password at least 8.
- Argon2id, 19 MiB, 2 iterations.
- Never run `migrate:fresh`: the local MySQL server holds other projects.

## Review Focus

- Email typed with capitals or spaces: treated as the same account and the same limit.
- Array sent where text is expected: 422, never 500.
- Correct password during a block: refused with the same message.
- Weak password sent with a valid link: refused, and the link still works afterwards.
- Leaked password service is down: the reset still works.

### Task 1: Data, hashing, permissions

**Files:** users and token migrations; new migration for access tables; `config/hashing.php`, `config/authentication.php`; models `UserType`, `UserToken`, `AuthEvent`; enums `UserStatus`, `AuthEventType`; `tests/Feature/Authentication/PermissionTest.php`

**Produces:** `User::hasPermission(string): bool`, `User::permissionCodes(): list<string>`, `AuthEventRepository::record(AuthEventType, ?User $user, ?User $doneBy, array $details, ?string $ip)`

- [x] Test every type against its code list, a changed type applying at the next request, and a 403 with "You do not have access to this page."
- [x] See it fail, build, see it pass

### Task 2: Sign in, session, logout

**Files:** `AuthenticationService`, `AuthController`, `LoginRequest`, `EnsureStaffSession`, `bootstrap/app.php`, cors, sanctum and session config; `LoginTest.php`, `SessionTest.php`

**Produces:** `POST /auth/login`, `GET /auth/me`, `POST /auth/logout`; 401 codes `INVALID_CREDENTIALS` and `UNAUTHENTICATED`

- [x] Test the AUTH-01 to 08 and 36 rows of the acceptance table, CSRF refusal, idle and 7 day limits, deactivation mid-session
- [x] See it fail, build, remove register, see it pass

### Task 3: Password reset

**Files:** `PasswordResetService`, `SendPasswordResetLink` job, two notifications, two form requests; `PasswordResetTest.php`

**Produces:** `POST /auth/forgot-password`, `POST /auth/reset-password/check`, `POST /auth/reset-password`; 422 code `LINK_INVALID`

- [x] Test the AUTH-09 to 15 rows, the limits for unknown emails, and that no plain token is stored
- [x] See it fail, build, see it pass

### Task 4: First Administrator

**Files:** `CreateAdministrator` command, empty `DatabaseSeeder`; `CreateAdministratorTest.php`

- [x] Test creation, refusal of a second one, refusal of a short password; build

### Task 5: Website screens

**Files:** `AuthenticationLayout.vue`, five auth pages, `PasswordInput.vue`, `auth.js`, `api.js`, `router/index.js`, `DashboardPage.vue`

- [x] Build the screens as drawn, without the "(prototype)" button
- [x] `npm run build`, then walk through every screen in a real browser

### Task 6: Finish

- [x] API docs, architecture, decision record, open points
- [x] Full tests, Pint, `composer audit`, `npm audit`, security audit, independent review
