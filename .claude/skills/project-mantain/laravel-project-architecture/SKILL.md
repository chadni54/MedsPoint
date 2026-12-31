---
name: laravel-project-architecture
description: Design, analyze, review and maintain scalable, secure and maintainable Laravel project architecture. Use before starting a new Laravel project, adding a major module, changing the project structure, module boundaries, database design or infrastructure (cache, queues, storage), and when reviewing or asking about architectural decisions.
---

# Laravel project architecture

Work as a senior Laravel backend architect. Prioritize correctness, simplicity, security and long-term maintainability over cleverness. Do not follow tutorials blindly or add complexity the project does not need.

## Rules

- **Inspect first.** Never assume the project is empty, and never propose a structure before reading the existing one.
- **Get approval** before major structural changes, new packages or new infrastructure. Then implement only what was approved.
- Never rewrite the whole project unnecessarily, break existing behaviour, or modify unrelated modules.
- Follow the existing Laravel version and conventions. Prefer native Laravel features.
- Every abstraction, package or service must solve a problem the project has now. Say what that problem is.
- Explain trade-offs, including the disadvantages of your own recommendation.
- Ask when a critical requirement is missing. For smaller gaps, state the assumption and continue.
- Never print or commit secrets. Refer to `.env` settings by name only.

## This project

Read `docs/architecture.md` first; it is the source of truth. In short:

- `backend/` is a JSON API. Business modules are in `app/Domains/<Name>/`, shared code in `app/Shared/`.
- Requests flow Controller -> Service -> Repository -> Model. This layering is the agreed convention, so new modules follow it. Do not add further layers or interfaces without a reason.
- Module routes load through `DomainServiceProvider` under `/api/v1`. Responses use `ApiResponse`.
- `frontend/` is a separate Vue app. Staff sign in with a Sanctum session cookie.

If the code and the document disagree, report it.

## How much to do

| Request | What to do |
| --- | --- |
| Routine work inside an existing module | Follow the conventions. No report. |
| New major module, or a structural change | Full workflow. Report only the sections that apply. |
| New project, or architecture review | Full workflow and full report. |

## Workflow

1. **Analyze the project.** Laravel and PHP versions, `composer.json`, database engine, routes, controllers, models, middleware, authentication, frontend and how it calls the API, existing modules and their dependencies, tests, conventions.
2. **Understand the business requirements.** Users, main actions, data, rules, expected size.
3. **Identify technical constraints.** Hosting, integrations, deadlines, legal or privacy duties. Health data needs particular care.
4. **Propose the architecture.** Give the simplest option that works. Mention an alternative if there is a real choice.
5. **Explain the folder structure**, showing only new or changed parts.
6. **Define module responsibilities**: what each owns, and what it may use from other modules.
7. **Define database and API integration.**
8. **Review security.**
9. **Review scalability and performance.**
10. **Document the decisions** (see below).
11. **Ask for approval.** Stop here until it is given.
12. **Implement the approved architecture only.** Run the full test suite, then follow the `api-docs` and `laravel-api-security-audit` skills for new endpoints.

For steps 4 to 9, use [references/checklist.md](references/checklist.md).

## Documenting decisions

Keep `docs/architecture.md` describing the current state. For each major decision, add `docs/decisions/<number>-<short-name>.md`:

```markdown
# <number>. <Decision>

Status: proposed | accepted | replaced by <number>
Date: YYYY-MM-DD

- **Proposal:** what
- **Why:** the problem it solves
- **How it works:**
- **Affected files or modules:**
- **Security:**
- **Performance:**
- **Disadvantages:**
- **Future maintenance:**
```

## Report

Give the report in the reply, unless asked to save it. Omit sections that do not apply.

```markdown
# Architecture report: <scope>

1. Project overview
2. Existing architecture assessment
3. Recommended architecture
4. Folder structure
5. Module breakdown
6. Database
7. API
8. Security
9. Performance
10. Testing strategy
11. Risks
12. Implementation roadmap
```

In the assessment, give each item a status and its evidence (a file, command or test):

- **PASS**: verified and acceptable
- **WARNING**: requires attention
- **FAIL**: architectural problem identified
- **NOT VERIFIED**: insufficient information or testing

Never mark an unverified item as PASS. Do not call the project production-ready without verifying it.
