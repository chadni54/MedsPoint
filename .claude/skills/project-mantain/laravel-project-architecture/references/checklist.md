# Architecture checklist

## Contents

1. Structure and patterns
2. Modules
3. Database
4. API
5. Security
6. Scalability and performance
7. Configuration
8. Errors and logging
9. Testing
10. Final review

## 1. Structure and patterns

- Controllers are lightweight: validate, authorize, call a service, respond. Business rules live in one place and are not duplicated.
- Dependencies are injected through the constructor.
- Choose patterns by need:

| Pattern | Use when |
| --- | --- |
| Service | There is business logic beyond a simple read or write, or several callers share it |
| Repository | The project already uses it, or queries are complex or reused |
| Interface | There are two or more implementations, or an external service must be swapped or faked |
| Event and listener | Several independent reactions follow one action, or modules must stay decoupled |
| Job | The work is slow or can fail and retry, such as email or external APIs |
| Enum | A field has a fixed set of values, such as a status |
| Trait | Small behaviour is shared by unrelated classes; prefer a class otherwise |

- Create a folder when there is a file to put in it, unless the project convention says otherwise.
- Every class has one clear responsibility.

## 2. Modules

- Each module has one responsibility and owns its models and tables.
- Modules use each other through services or events, not by querying another module's tables.
- No circular dependencies. If two modules need each other, move the shared part, use an event, or merge them.
- `Shared` contains no business rules and does not depend on any module.

## 3. Database

- Relationships have foreign keys with a deliberate delete rule.
- Unique and not-null rules are enforced by the database as well as by validation.
- Columns used in filters, joins and sorting are indexed. Do not index everything.
- Money is stored as decimal or integer minor units, never float.
- Multi-step writes use transactions. Stock and balance changes are safe under concurrent requests.
- Migrations are reversible where possible. Never edit one that has already run in a shared environment.
- Soft deletes only where restore or history is needed; check their effect on unique columns.
- Records that need an audit history have one. Orders keep a copy of the price and name at purchase time.
- Data ownership is clear. Multi-tenant data has a tenant key applied to every query.
- Code avoids behaviour that differs between the local and production database engines.

## 4. API

- RESTful plural resource routes under a version prefix, with correct methods and status codes.
- Form Requests for input, API Resources for output, one JSON response format, central exception handling.
- Authentication middleware on every non-public route, and policies for access to records.
- Lists are paginated with a maximum page size. Filters and sort fields use an allowlist.
- Breaking changes need a new version or a coordinated frontend change.

## 5. Security

Design-level review only. Use the `laravel-api-security-audit` skill for code.

- Authentication method suits the clients. Token lifetime and revocation are defined.
- Roles and permissions are defined by least privilege and checked on the server.
- Ownership and tenant come from the signed-in user, never from the frontend.
- Input validation, mass assignment, SQL injection, XSS, CSRF (for cookie sessions), rate limits and uploads have a planned approach.
- Sensitive data is identified: who can see it, whether it is encrypted, how long it is kept.

## 6. Scalability and performance

- Avoid N+1 queries: eager load, and select only needed columns.
- Measure before optimizing. Start with queries and indexes, then caching.
- Add Redis, queues, search engines or extra servers only with a stated need. Laravel's database cache and queue drivers are often enough at first.
- Cached data has a clear key, lifetime and invalidation.
- The API keeps no state on the local disk or in memory if it will run on several servers. Uploads go through the Storage facade so the disk can change.

## 7. Configuration

- `.env` is not in version control. `.env.example` lists every setting without real secrets.
- `env()` is called only in config files.
- Database, cache, queue, mail, storage and logging settings are reviewed per environment.
- Production uses `APP_ENV=production` and `APP_DEBUG=false`, and the web root is `backend/public`.

## 8. Errors and logging

- Validation, authentication, authorization, not-found, database and external API failures return consistent responses.
- External calls have timeouts, limited retries and a defined failure behaviour.
- Production responses contain no stack traces, SQL or secrets.
- Logs carry enough context to investigate, with passwords, tokens and personal data removed.

## 9. Testing

- Follow the project's framework (PHPUnit here).
- Feature tests for every endpoint: success, validation failure, unauthenticated, unauthorized.
- Unit tests for business rules such as pricing and status changes.
- Database tests for constraints and complex queries, on the production engine if behaviour could differ.
- Integration tests with external services faked.
- A regression test for each bug fixed.

## 10. Final review

- [ ] Project structure is understandable
- [ ] Modules have clear responsibilities
- [ ] Business logic is separated appropriately
- [ ] Controllers are lightweight
- [ ] Database responsibilities are clear
- [ ] API standards are consistent
- [ ] Authentication is properly designed
- [ ] Authorization is properly designed
- [ ] Security requirements are addressed
- [ ] Dependencies are justified
- [ ] Error handling is consistent
- [ ] Testing strategy is defined
- [ ] Performance risks are considered
- [ ] Deployment requirements are understood
- [ ] Documentation is available
