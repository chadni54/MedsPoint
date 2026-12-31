# 0001. Cookie sessions for staff

Status: accepted
Date: 2026-12-31

- **Proposal:** Staff sign in with a Laravel session in an HttpOnly cookie, through Sanctum. Riders will use Bearer tokens.
- **Why:** The first version kept a Bearer token in `localStorage`, where any script on the page can read it.
- **How it works:** Sanctum starts a session, with CSRF checks, for requests from the addresses in `CORS_ALLOWED_ORIGINS`. The `staff` middleware checks the account and the time limits on each request.
- **Affected files or modules:** `backend/app/Domains/Authentication/`, `config/sanctum.php`, `config/cors.php`, `frontend/src/services/api.js`. Every admin panel route uses `auth:sanctum` and `staff`.
- **Security:** Sessions can be ended on the server at once. Session IDs are stored as they are, not hashed. A stolen copy of the table is not enough to use them, because the cookie is encrypted with `APP_KEY`.
- **Performance:** One session read and write, and one user read, for each request.
- **Disadvantages:** The website and API must share a parent domain, such as `app.example.com` and `api.example.com`, with `SESSION_DOMAIN=.example.com`. `SESSION_DRIVER` must stay `database`, because ending a user's sessions deletes their rows.
- **Future maintenance:** The SRS describes a custom `user_sessions` table. If session history is needed, add it beside this one.
