---
name: laravel-api-security-audit
description: Audit Laravel API endpoints for security vulnerabilities and insecure coding, and report findings by severity. Use whenever backend API code is created or modified (routes, controllers, form requests, middleware, models, API resources, services, policies, authentication, authorization, file uploads, database queries, CORS or rate limits), even if the user does not mention security, and when the user asks for a security review of the API.
---

# Laravel API security audit

Review every new or changed API endpoint. An API that works correctly is not necessarily secure.

## Rules

- **Ask before fixing.** Explain the vulnerabilities first, then get approval before making security-related changes to existing code. Code being written in the current task should be written securely from the start; that needs no separate approval.
- **Report only what was checked.** Mark a check PASS only if you tested it or traced it in the code, and say which. Anything else goes under "Not checked".
- Never claim an API is completely secure.
- Never put secrets, passwords, API keys or tokens in a report. Do not print `.env` values; name the setting only.
- Never weaken a protection to make a test pass.
- Do not break existing API behaviour. Follow the project's Laravel version, architecture and conventions (`docs/architecture.md`).
- Prefer Laravel's built-in features. Do not add a package unless nothing built in does the job, and ask first.
- Test only the local application and test database. Never attack a deployed site.

## Workflow

1. **Set the scope.** List the endpoints: `php artisan route:list --path=api --except-vendor -v` (run in `backend/`; `-v` shows middleware). Audit the new or changed ones, plus others that share the changed code. If asked for a full audit, take all of them.
2. **Read the whole path** of each endpoint: route, middleware, form request, controller, service, repository, model, resource, policy, migration. Also read shared code it relies on: `bootstrap/app.php`, `app/Providers/`, `app/Shared/`, `config/cors.php`, `config/sanctum.php`.
3. **Go through [references/checklist.md](references/checklist.md)** in order: authentication, authorization, input validation, database, XSS and injection, files, tenant isolation, API protection, business logic, Laravel specifics. Skip sections that do not apply, and say so in the report.
4. **Confirm each suspicion.** Trace how input reaches the weak spot, or reproduce it with a test. Drop it if the code already prevents it. If it cannot be confirmed, report it as unconfirmed.
5. **Run the checks:**
   - `php artisan test` in `backend/`
   - `composer audit` in `backend/` and `npm audit` in `frontend/`
6. **Write the report** in the format below.
7. **Ask which findings to fix.** After approval, fix them and add a test for each that fails without the fix. Run the full test suite, then update the API docs with the `api-docs` skill if behaviour changed.

## Severity

| Level | Meaning |
| --- | --- |
| CRITICAL | Severe and exploitable now: authentication bypass, SQL injection, remote code execution, mass data exposure |
| HIGH | Exposes sensitive data or allows unauthorized operations: IDOR, privilege escalation, price manipulation |
| MEDIUM | A weakness that needs attention, or needs extra conditions to exploit: weak rate limiting, account enumeration |
| LOW | Minor hardening |
| PASS | Checked and found sound |

Judge severity by realistic impact. Do not inflate it.

## Report format

Give the report in the reply. Save it to a file only if asked.

````markdown
# Security audit: <scope>

**Result:** <count per severity>. <One sentence on the most important issue.>

## CRITICAL / HIGH / MEDIUM / LOW   (only levels that have findings)

### <n>. <Vulnerability name>
- **Location:** `path/File.php:line`
- **Endpoint:** `METHOD /api/v1/...`
- **Risk:** what is wrong and why it matters
- **Exploit:** how an attacker would use it
- **Confirmed by:** test, code trace, or unconfirmed
- **Fix:** recommended solution, with a secure Laravel code example
- **Test:** the automated test to add

## PASS
- <check>: <how it was verified>

## Not checked
- <check>: <why>

## Remaining risks
- <risk>
````

Keep exploit explanations just detailed enough to understand and test the problem.

## Tests

Write PHPUnit feature tests in `backend/tests/Feature/<Domain>/`. Always cover both sides: authorized access succeeds, unauthorized access is rejected. Where they apply, cover:

- no token, expired token, revoked token
- wrong role or permission; another user's record; another tenant's record
- missing, invalid, oversized and wrong-type input (an array where a string is expected)
- HTML, script and SQL injection strings
- extra fields such as `role`, `is_admin`, `user_id` or `price` (mass assignment)
- disallowed, oversized and disguised file uploads
- rate limits
- sensitive fields missing from the response
