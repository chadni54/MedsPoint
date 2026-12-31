# Analysis guide

## Contents

1. Discovery and documents
2. Module and feature breakdown
3. Functional requirements
4. Non-functional requirements
5. Roles and permissions
6. Workflows
7. Database
8. API
9. Validation
10. Edge cases
11. Integrations
12. Dependencies
13. User stories and acceptance criteria
14. Gaps and conflicts
15. Priorities and roadmap

## 1. Discovery and documents

Establish: purpose, business objectives, the problem being solved, target users, the current system or manual process, modules, integrations, technical constraints, expected outcomes.

Sources: SRS, BRD, FRD, technical specifications, user stories, workflows, UI/UX designs, API and database documents, client feedback, change requests, and the code.

For each document, record its purpose, functional and non-functional requirements, dependencies, restrictions, and anything missing, conflicting or ambiguous. If two documents disagree, note both versions and their dates.

## 2. Module and feature breakdown

Project -> Module -> Submodule -> Feature -> Sub-feature -> Business rules -> Acceptance criteria

For each module: purpose, main functions, user interactions, inputs, outputs, actions, dependencies, permissions, validation, security, business rules, error scenarios.

## 3. Functional requirements

Consider for each module: create, read, update, delete, restore, search, filter, sort, paginate, import, export, upload, download, statuses, approvals, notifications, reports, dashboard, integrations. Include only what the requirements support.

For each feature:

| Item | Content |
| --- | --- |
| ID, name, source | |
| Purpose | |
| User interaction | |
| Input | |
| Processing logic | |
| Output | |
| Validation | |
| Authorization | |
| Success scenarios | |
| Failure scenarios | |

## 4. Non-functional requirements

- **Performance:** response expectations, concurrent users, data volume, background work, caching.
- **Security:** authentication, authorization, privacy, tenant isolation, validation, audit logs, sensitive data.
- **Reliability:** error handling, transactions, consistency, backup and recovery.
- **Scalability:** growth of data, users and modules; infrastructure.
- **Maintainability:** code organization, documentation, testing, reuse, versioning.

If the project handles health, prescription or payment data, ask which country's rules apply and who is responsible for compliance. Do not state legal requirements from memory as fact.

## 5. Roles and permissions

List every user type, including guests and custom roles. For each: accessible modules, actions, special actions, restricted data.

| Module / action | Guest | Customer | Staff | Admin |
| --- | --- | --- | --- | --- |
| Example: view orders | no | own | all | all |

Actions to consider: view, create, edit, delete, restore, export, approve. Use "own", "company" or "all" to show scope, and "?" where not defined. Apply least privilege.

State whether each permission is role-based, user-specific, company-specific, resource-specific or context-dependent.

## 6. Workflows

For each: starting point, responsible user, inputs, steps, status transitions, approvals, notifications, and completion, cancellation, failure and retry conditions.

| From | To | Who | Condition | Effects (notify, stock, log) |
| --- | --- | --- | --- | --- |

Anything not in the table is an invalid transition and must be rejected. Do not infer the process from status names alone; confirm it.

## 7. Database

Identify entities, relationships, ownership, uniqueness, audit, soft delete and history needs, and duplicate data risks.

For each table: name, purpose, relationships, constraints, indexes, and:

| Column | Type | Nullable | Default | Notes |
| --- | --- | --- | --- | --- |

Do not write final migrations before this is reviewed.

## 8. API

For each endpoint: method and path under `/api/v1`, purpose, requirement ID, authentication, authorization and data scope, parameters, body, validation, response, status codes, errors, pagination and filters, rate limit.

Every endpoint must trace to a requirement.

## 9. Validation

| Field | Type | Required | Min / max | Allowed values or format | Unique / exists | Conditional or cross-field rules |
| --- | --- | --- | --- | --- | --- | --- |

Consider missing, empty, null, unexpected, duplicate, malicious and boundary values.

## 10. Edge cases

Check at least: duplicate submission, refresh during submission, lost connection, failed transaction, two users editing the same record, permission lost during a workflow, related record deleted, failed upload, external API down, repeated payment callback, invalid status transition, access to another user's record, missing or wrong tenant.

| Scenario | Impact | Expected behaviour | Validation | Security control | Test |
| --- | --- | --- | --- | --- | --- |

If the expected behaviour is a business choice, make it a question.

## 11. Integrations

Payment, email, SMS, storage, authentication, CRM, accounting, webhooks and so on. For each: purpose, credentials needed (names only), authentication, request and response format, timeout, retries, rate limits, failure handling, webhook verification, synchronization, security risks.

Take details from the provider's current documentation. Always plan for the service being unavailable.

## 12. Dependencies

Work out which modules must exist first, which provide shared data, where modules communicate, and any circular dependency. Recommend a build order.

## 13. User stories and acceptance criteria

```
As a [role], I want to [action], so that [outcome].
```

Criteria are numbered and testable. Cover success, validation failure, unauthorized access and important edge cases. Replace vague words such as "fast" with a measurable value, or raise a question.

## 14. Gaps and conflicts

Look for missing, ambiguous, conflicting or duplicate requirements, incomplete workflows, and undefined validation, permissions, data, errors or integration behaviour.

| ID | Question | Why it matters | Blocks | Priority | Recommendation |
| --- | --- | --- | --- | --- | --- |

High priority: affects architecture, security, database design or scope.

## 15. Priorities and roadmap

- Group as Must, Should, Could, and Won't have for the current scope. The user decides the final grouping.
- Mark high-risk, security-critical and complex items, and testing priorities.
- Order the phases by dependency. Each phase ends with something usable.
- Do not give time estimates without knowing team capacity and complexity.
