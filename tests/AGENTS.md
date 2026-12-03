# tests/AGENTS.md — Testing Instructions

**Role: HOW TO TEST.** This document defines repository-specific instructions for creating, changing, and running tests under `tests/`. It supplements the root `/AGENTS.md`; it does not replace it, redefine project architecture, or describe planned test coverage as current behavior.

## Read first

Before changing tests:

- Read `/AGENTS.md`.
- Read `/.agents/se_principle.md` when making decisions about test design, mocking, abstraction, helper extraction, or test architecture.
- Read `/docs/testing.md` for the current supported test workflows.
- Inspect the relevant Codeception suite configuration and existing tests before adding new coverage.
- Preserve the existing test structure, starter-kit scripts, and bootstrap unless a demonstrated requirement cannot be met through existing configuration or extension points. Do not disable application behavior simply to make a test pass.

## Current test structure

The repository currently contains Codeception suites for five application areas:

```text
tests/
├── common/
│   ├── unit/
│   ├── fixtures/
│   └── _support/
├── backend/
│   ├── functional/
│   ├── unit/
│   ├── acceptance/
│   ├── _pages/
│   └── _support/
├── frontend/
│   ├── functional/
│   ├── unit/
│   ├── acceptance/
│   ├── _pages/
│   └── _support/
├── api/
│   ├── functional/
│   └── _support/
└── console/
    ├── unit/
    └── _support/
```

Do not assume suites that are not present. In particular, do not document or depend on `integration/`, `api/contract/`, or `console/functional/` as current repository behavior unless those suites are actually added.

## Testing boundaries

- Follow the existing Codeception suite boundaries for each application.
- Test canonical shared domain behavior against models and shared code under `common/`.
- Treat canonical ActiveRecord models in `common/models/` as the source of truth for shared domain behavior.
- Test backend search models only for their search, filtering, sorting, and query-parameter responsibilities.
- Do not treat search models, form models, API resources, or presentation helpers as replacements for canonical domain models.
- Keep tests close to the application or shared layer whose behavior they exercise.

## General testing rules

- Every bug fix should include a regression test when the failure can be reproduced automatically.
- Prefer deterministic and repeatable tests.
- Do not depend on test execution order.
- Avoid shared mutable state between tests.
- Never use production databases or production services.
- Avoid external internet access and unnecessary third-party runtime dependencies in automated tests.
- Prefer behavior-oriented assertions over assertions tied to private implementation details.
- Do not weaken or remove existing assertions merely to make a change pass.
- Keep fixture and test data explicit and predictable.

## Priorities and integration coverage

Prioritize canonical shared domain logic in `common/` and backend functional/access-control behavior. Console and API coverage should focus on implemented behavior; frontend and acceptance coverage is selective according to risk. These priorities describe where to add coverage, not a claim that all scenarios already have tests.

Use database-backed tests in the existing suites when testing collaboration between ActiveRecord models, lifecycle hooks, audit/UUID, query scopes, transactions, soft delete/restore, and RBAC persistence. A dedicated integration suite is not required merely to test integration behavior. Prefer real isolated persistence to mocking the database for transaction and integrity guarantees.

For the demographic domain, prioritize membership history, family transfer and head succession, marriage/death-derived status synchronization, rollback on partial failures, reference integrity, and authorization boundaries. Test both successful operations and rejected mutations; inspect persisted state after failure. Cover concurrency and stale-record cases when the behavior depends on locking. Use synthetic data only.

## Unit tests

Use unit suites for focused behavior that fits the existing suite configuration.

Good targets include:

- domain methods;
- validators;
- helpers;
- formatters;
- query scopes and query classes;
- small services or components;
- isolated behavior logic;
- search-model filtering and sorting behavior.

Guidelines:

- Keep tests as focused as practical.
- Avoid unnecessary filesystem, network, or external-service dependencies.
- Do not unit test trivial getters/setters or Yii2 framework internals.
- Be aware that existing Yii2 unit suites may still bootstrap Yii, use fixtures, or use the test database. Do not assume every test under `unit/` is a pure framework-free unit test.
- Use the lightest setup that accurately exercises the behavior under test.

## Functional tests

Use functional tests for application behavior that requires Yii application bootstrapping and request handling.

When applicable, cover:

- route resolution;
- HTTP status and redirects;
- request validation;
- authentication and session behavior;
- RBAC and access-control boundaries;
- form submission;
- flash messages;
- rendered responses.

For backend changes, add access-control and permission coverage when the changed behavior is protected by authentication, RBAC, or `GlobalAccessBehavior`.

Do not add unrelated functional scenarios merely because a feature area already has a suite.

## Acceptance tests

Backend and frontend acceptance suites currently use an HTTP server on `127.0.0.1:8080`.

Acceptance tests therefore require the documented web-server setup. Do not assume that every test command starts this server automatically.

Follow `docs/testing.md` when running acceptance coverage.

Existing `Cept` tests may remain. For new tests, follow the naming and style already used by the relevant suite; do not mass-convert existing tests solely for naming consistency.

## Console tests

Console coverage should focus on project-owned behavior and operational safety.

When changing console commands:

- verify command bootstrap and routing;
- test project-specific validation and safety rules;
- test configuration parsing where practical;
- avoid retesting Yii2 console framework internals;
- avoid destructive tests against non-test databases.

For project migration changes, verify the `project-migrate` command wiring and use isolated test configuration. Do not run destructive migration actions against non-test databases.

## API tests

Use the existing API functional suite for API behavior that currently exists.

When changing API behavior, test the relevant:

- status codes;
- authentication and authorization;
- response structure;
- serialization;
- request validation;
- rate-limiting behavior when affected.

Do not introduce contract-test or compatibility-test requirements unless the repository actually adds those suites or the task explicitly requires them.

## Fixtures and database

- Test configuration uses `TEST_DB_DSN`, `TEST_DB_USERNAME`, and `TEST_DB_PASSWORD`.
- Never point automated tests at the application or production database.
- Use existing fixtures when they represent the required data accurately.
- Add or modify fixtures only when the behavior under test requires it.
- Keep fixture data minimal and deterministic.
- Do not make tests depend on seed data that is unrelated to the scenario.

The test database must exist before any migration command connects. `app/setup` creates tables through migrations, not the MySQL database itself. It also processes shared application paths and `.env` keys; for an initialized development workspace prefer the four test migration streams described in `docs/testing.md`.

- Verify the effective test DSN is separate from development before running fixtures, migrations, or destructive operations. Never use `project-migrate/fresh` or `project-rbac-migrate/fresh`.
- Use `tests/bin/yii` for test migrations; apply starter-kit DB, starter-kit RBAC, project DB (including seeds), then project RBAC in that order.
- Database-backed domain tests should isolate writes with a transaction and roll back in `finally` when suitable. Check the suite's transaction configuration and avoid implicit commit operations inside rollback-based tests. Restore any modified application state or identities.
- The common unit application is a web application. Its `user` component must configure `common\\models\\User` as `identityClass`, with sessions and auto-login disabled. Guest/system audit actor IDs may be null; authenticated actor IDs must be preserved. Do not suppress audit exceptions or disable audit behaviors to work around an invalid test configuration.
- Do not hardcode actual actor IDs for persistence tests; use a valid fixture or test-created identity.

## Running tests

Use the maintained repository workflow first.

### Docker

The primary project entry point is:

```bash
make test
```

This creates the starter-kit's default test database, builds Codeception actors, prepares the test application, and runs the suite. If `TEST_DB_DSN` points to a different database, provision that database explicitly and verify the workflow targets it. Do not assume the existing scripts dynamically derive database names.

Acceptance suites additionally require the HTTP server documented in `docs/testing.md` when it is not started by the chosen workflow.

### taskctl

The supported taskctl workflow is:

```bash
taskctl docker:tests
```

This workflow starts the Docker stack, starts the acceptance-test server, prepares the test database/application, and runs Codeception.

### Composer workflow

```bash
composer run-script docker:tests
```

is an alternative lower-level workflow. It starts the acceptance HTTP server in the foreground and instructs the developer to run the Codeception suite from another terminal.

Do not describe this Composer command as a single-command full-suite runner.

### Targeted runs

Prefer the smallest relevant suite or test while developing, for example:

```bash
docker compose exec -T console vendor/bin/codecept run common
docker compose exec -T console vendor/bin/codecept run backend
docker compose exec -T console vendor/bin/codecept run frontend ArticleCest
```

Use `docker compose`, not the legacy `docker-compose` form.

For local runs, use `vendor/bin/codecept run -c tests/common unit TestClass` after preparing the separate test database. See `docs/testing.md` for host versus Docker configuration and troubleshooting.

Run the broader suite after targeted verification when the change can affect multiple applications or shared code.

## Regression tests

- A regression test should reproduce the original failure condition.
- Keep the regression test focused on the behavior that broke.
- Prefer the smallest suite that can reliably reproduce the issue.
- Security-sensitive, permission-sensitive, and data-integrity regressions deserve explicit coverage.

## Test naming

Use names that describe behavior and expectations.

For class-based tests, examples include:

```php
ArticleQueryTest
GlobalAccessBehaviorTest
CreateArticleCest
```

For test methods, prefer expectation-oriented names such as:

```php
public function guestCannotAccessDashboard()
public function publishedScopeReturnsOnlyPublishedArticles()
```

Follow the style already used in the relevant suite. Do not rename existing tests solely to enforce a new naming convention.

## Verification discipline

When changing application code:

1. run the smallest relevant test;
2. fix failures caused by the intended change;
3. run the relevant suite;
4. run broader project tests when shared behavior may be affected;
5. review failures before changing tests;
6. do not alter expected behavior merely to satisfy a failing test unless the specification itself changed.

When changing test infrastructure or shared fixtures, verify more than one affected suite.

Distinguish syntax checks, environment/bootstrap errors, assertion failures, and successful runtime tests. An error before assertions does not verify domain behavior. Record the exact commands and outcomes; if a test or workflow cannot be run, state that limitation clearly in the work summary.

## Documentation boundary

- Keep this file focused on testing instructions.
- Keep general repository workflow and architecture rules in `/AGENTS.md`.
- Keep software-design principles in `/.agents/se_principle.md`.
- Keep runnable developer instructions and workflow details in `/docs/testing.md`.
- Do not duplicate roadmap or planned test architecture here unless it becomes current repository behavior.

## Core rule

Use the smallest reliable test that proves the required behavior, keep test data isolated and deterministic, and follow the repository's actual Yii2 and Codeception setup rather than inventing parallel test architecture.
