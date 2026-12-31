# Open points

When a point is decided, write the decision and date in its row. The "Code" column describes the code before part 1 was built on 31 December 2026. Where there is a decision, the code now follows it.

## A. The SRS and the code disagree

| # | Topic | SRS | Code | Recommendation | Decision |
| --- | --- | --- | --- | --- | --- |
| A1 | Self sign-up | Removed from the project | `POST /auth/register`, `RegisterPage.vue` and tests exist | Remove them before release: anyone can create an account | Removed. 31 Dec 2026 |
| A2 | Database | PostgreSQL | MySQL in `.env.example` and README; tests use SQLite | Decide before the first new migration. Use Laravel's portable column types either way | MySQL, with portable column types. 31 Dec 2026 |
| A3 | User ID | uuid | auto-increment integer | uuid, changed now while there is no real data. Sanctum's `tokenable` columns must change too (`uuidMorphs`) | uuid. 31 Dec 2026 |
| A4 | Column names | `full_name`, `password_hash` | `name`, `password` | `full_name`; keep `password`, which Laravel's auth expects, unless the SRS name is required | `full_name`, and keep `password`. 31 Dec 2026 |
| A5 | Web session | HttpOnly cookie with CSRF protection | Bearer token in `localStorage`; CORS has credentials off | Follow the SRS with Sanctum's cookie sessions. Scripts on the page can read `localStorage`. Riders keep Bearer tokens | Cookie session for staff. See `docs/decisions/0001`. 31 Dec 2026 |
| A6 | Session table | `user_sessions` | Laravel's `sessions` and Sanctum's `personal_access_tokens` | Depends on A5. Prefer extending the built-in tables to writing a custom session system | Laravel's `sessions` table. 31 Dec 2026 |
| A7 | Error format | `{ "error": { code, message, fields } }` | `{ success, message, code, errors }` from `ApiResponse` | Keep `ApiResponse`, which every module and the frontend use, and correct the SRS | Keep `ApiResponse`. The SRS still needs correcting. 31 Dec 2026 |
| A8 | JSON names | camelCase, `pageSize`, `items`, `total` | snake_case | Pick one for all modules before the second module is built | snake_case. 31 Dec 2026 |
| A9 | Wrong sign in | 401, SRS message | 422, "Invalid credentials." | Follow the SRS. In `frontend/src/services/api.js` every 401 is treated as an ended session, so make sign in an exception | 401 with `code` `INVALID_CREDENTIALS`. 31 Dec 2026 |
| A10 | Sign in limits | 5 tries per account, then a 15 minute block with the same message; 20 failures per address | `throttle:auth-login`, 5 requests a minute per email and address, then 429 | Replace the throttle with AUTH-06 and AUTH-36. As it stands, the sixth try shows a different answer | Done as the SRS says. 31 Dec 2026 |
| A11 | Hashing | Argon2id | Laravel's default, bcrypt | Set the hash driver to `argon2id`. Check that the server's PHP supports it | argon2id. 31 Dec 2026 |
| A12 | Name | "MedPoint" in the SRS and wireframes | "MedsPoint" | Ask which is right before writing screens and emails | "MedsPoint" for now. Confirm with the client. 31 Dec 2026 |

## B. Gaps and contradictions in the SRS

| # | Point | Suggestion | Decision |
| --- | --- | --- | --- |
| B1 | AUTH-26 lets the Administrator choose a status, but section 3.7 always starts at `invited` | Always `invited`, no status field on Add user | |
| B2 | AUTH-13 compares with the current password, but the message says "not used before". No table keeps old passwords | Compare with the current one only | Current password only. 31 Dec 2026 |
| B3 | `auth_events` rows are never deleted by the application, but logs are kept for 12 months | Ask who removes old rows, and how | |
| B4 | Not said whether Change password ends other sessions | End the others, keep the current one | As suggested. 31 Dec 2026 |
| B5 | Not said what happens when an invited user asks for a password reset | Same message, no email. An Administrator resends the invite | As suggested. 31 Dec 2026 |
| B6 | Resend limits rely on `user_tokens`, which has no rows for unknown emails, so a visible limit would reveal accounts | Limit by typed email for everyone | As suggested. 31 Dec 2026 |
| B7 | Nothing stops an Administrator removing `permissions.manage` or `users.manage` from their own type | Refuse, as in AUTH-30 | |
| B8 | Changing staff to `delivery_rider`, or back, would break the `rider_profiles` rule | Allow changes between the three web types only | |
| B9 | "PIN is locked" confirms that a rider ID exists | Accept as written; rely on the AUTH-36 limit | |
| B10 | No message for AUTH-36 (429) | Ask for wording | "Too many attempts. Please try again later." for now. 31 Dec 2026 |
| B11 | The source of the leaked password list is not named. Laravel's `uncompromised()` sends part of the password's hash to an outside service, and accepts the password if that service is down | Confirm that is acceptable, or use a local list | Laravel's `uncompromised()` check, 3 second limit. 31 Dec 2026 |
| B12 | Rider deactivation and reactivation have rules but no endpoint here | Build in the Riders module | |
| B13 | Not said whether riders may edit their profile with `PATCH /auth/me` | Read only for riders | |

## C. Questions for the client (SRS section 9)

Use the current answer until the client replies.

| # | Question | Use for now | Decision |
| --- | --- | --- | --- |
| C1 | Are Dispatcher and Pharmacy staff separate types? What can a dispatcher not open? | Separate, same access except full NHS number and export | |
| C2 | Can one person hold two user types? | No | |
| C3 | Is a second step needed at web sign in? | No. The SRS says to raise the minimum password from 8 to 15 if that stays | |
| C4 | Is the PIN 4 or 6 digits? | 6 | |
| C5 | Which staff can reset a PIN? | All three web types | |
| C6 | Are the time limits right? | As in requirements.md | |
| C7 | Should "Admin log in" become "Log in"? | "Admin log in" | |
| C8 | Can a dispatcher see full NHS numbers and export patients? | No to both | |
| C9 | Are the quality targets right? How many users? | As in requirements.md | |
| C10 | Who is responsible for clinical safety (DCB0129) and the data protection impact assessment? | Not in scope. Needs expert advice before go-live | |
| C11 | Has the client signed off the V2 wireframes? | Build as drawn | |
| C12 | Who handles UK GDPR and the NHS DSPT? | Technical controls only. Never claim compliance | |
