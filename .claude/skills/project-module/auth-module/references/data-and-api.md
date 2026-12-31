# Data and API

As written in SRS 01 sections 4 and 5. Several points differ from the current code: read [open-points.md](open-points.md) before creating migrations or endpoints.

## Tables

**`user_types`**: `code` varchar(30) PK, `name` varchar(50), `channel` (`web`, `mobile`), `login_method` (`password`, `pin`), `is_active` default true.
Rows: `administrator`, `pharmacy_staff`, `dispatcher` (web, password); `delivery_rider` (mobile, pin). Names: Administrator, Pharmacy staff, Dispatcher, Delivery rider.

**`users`**

| Column | Type | Rule |
| --- | --- | --- |
| `id` | uuid | PK |
| `user_type` | varchar(30) | required, FK `user_types.code` |
| `full_name` | varchar(120) | required |
| `email` | varchar(254) | unique in lower case; required for web types, optional for riders |
| `phone` | varchar(20) | required for riders, optional for others |
| `password_hash` | varchar(255) | web users only, empty until set |
| `status` | varchar(10) | `invited`, `active`, `inactive` |
| `failed_login_count` | smallint | default 0; wrong passwords or PINs; back to 0 on correct sign in, reset, or when a block ends |
| `locked_until` | timestamptz | set after 5 wrong passwords |
| `last_login_at` | timestamptz | empty until first sign in |
| `created_by` | uuid | FK `users.id`, empty for the first Administrator |
| `created_at`, `updated_at` | timestamptz | required |

**`rider_profiles`** (exactly one per `delivery_rider`, none for others): `user_id` PK and FK, `rider_code` varchar(20) unique such as RD-1001, `rider_type` (`in_house`, `freelance`), `pin_hash` required, `must_change_pin` boolean, `pin_locked_at` set after 5 wrong tries and cleared by a staff reset.

**`permissions`**: `code` varchar(60) PK, `module` varchar(40), `description` varchar(200).

**`user_type_permissions`**: `user_type` FK, `permission_code` FK, PK on both.

**`user_sessions`**: `id` uuid, `user_id` FK, `token_hash` unique, `channel`, `remember_me` default false, `ip_address`, `device_info` varchar(255), `created_at`, `last_used_at`, `expires_at`, `ended_at` (set on logout, password or PIN reset, or deactivation).

**`user_tokens`** (reset and invite links): `id` uuid, `user_id` FK, `purpose` (`password_reset`, `invite`), `token_hash` unique, `created_at`, `expires_at` (60 minutes or 72 hours), `used_at`, `cancelled_at` (set when a newer link replaces it).

**`auth_events`** (feeds Activity logs): `id` bigint, `user_id` FK (the account; empty when the email or rider ID is unknown), `event` varchar(40), `done_by` FK `users.id`, `details` JSON with old and new values, `ip_address` optional, `created_at`.

Events: `login_ok`, `login_failed`, `login_blocked`, `login_unblocked`, `pin_locked`, `pin_reset`, `pin_changed`, `logout`, `password_reset_requested`, `password_reset`, `password_changed`, `user_created`, `user_updated`, `user_type_changed`, `user_invited`, `user_activated`, `user_deactivated`, `permissions_changed`.

**Indexes**: `users` on `user_type` and `status`; `user_sessions` on `user_id`; `auth_events` on `user_id` and `created_at`.

User types and permission codes are loaded by a migration, not a seeder.

## Endpoints

All under `/api/v1`.

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| POST | `/auth/login` | public | Web sign in: email, password, remember me |
| POST | `/auth/rider/login` | public | Rider sign in: rider ID, PIN |
| POST | `/auth/forgot-password` | public | Send the reset link |
| POST | `/auth/reset-password` | public, valid link token | Set a password from a reset or invite link |
| POST | `/auth/rider/change-pin` | signed-in rider | Choose a new PIN |
| POST | `/auth/change-password` | signed-in web user | Change password |
| POST | `/auth/logout` | signed in | End the session |
| GET, PATCH | `/auth/me` | signed in | Own profile, with user type and permissions |
| GET | `/user-types` | `users.manage` | User types and their permissions |
| PUT | `/user-types/{code}/permissions` | `permissions.manage` | Set permissions for a user type |
| GET, POST | `/users` | `users.manage` | List or add staff users |
| GET, PATCH | `/users/{id}` | `users.manage` | View, edit, change status or user type |
| POST | `/users/{id}/resend-invite` | `users.manage` | Send a new invite link |
| POST | `/users/{id}/unblock` | `users.manage` | Remove a sign in block |
| POST | `/riders` | `riders.manage` | Add a rider; returns the temporary PIN once |
| POST | `/riders/{id}/reset-pin` | `riders.reset_pin` | Issue a temporary PIN |
| GET | `/activity-logs` | `activity_logs.view` | Login and user history, with filters |

The rider list and edit screens belong to the Riders module.

Status codes: `401` not signed in, session ended or wrong sign in details; `403` no permission; `404` no such record; `409` conflicts with saved data, such as an email already used; `422` invalid fields; `429` too many tries; `500` with a reference number and no technical details.

Sign in returns the user's id, full name, email, user type (`code` and `name`) and list of permission codes.
Lists take a page and page size (default 25, maximum 100) and return the items and the total.
