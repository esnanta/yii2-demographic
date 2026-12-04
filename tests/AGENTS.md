# AGENTS.md — Test Directory Instructions

**Scope:** All work under `tests/`, including test configuration, fixtures, support code, and documentation. Follow the root [AGENTS.md](../AGENTS.md) as well.

## Before making changes

- Read the root instructions, the relevant application code, existing tests, suite configuration, and fixture definitions.
- Consult [testing principles](../.agents/testing_principles.md) when choosing coverage, isolation, or test doubles, and [software engineering principles](../.agents/se_principle.md) when making design decisions.
- Use [README.md](README.md) for setup, commands, and troubleshooting. Do not duplicate operational instructions here.
- Preserve starter-kit scripts, bootstrap, and existing suite structure. Prefer narrowly scoped configuration or existing extension points. Explain and test any unavoidable inherited-code change.

## Test placement and scope

- Place shared domain, model, query, behavior, and component tests in the existing common suite.
- Place request lifecycle, forms, authorization, and response tests in the corresponding application suite.
- Test search models for filtering, sorting, and input mapping; test domain rules on canonical models in `common/models/`.
- Use existing suites for database-backed integration coverage. Do not create additional suites or parallel test infrastructure without a demonstrated need.
- Follow existing namespaces, filenames, and Codeception conventions. Use behavior-oriented names; do not mass-convert existing Cept tests or rename unrelated tests.

## Coverage requirements

- Add a regression test for a reproducible bug fix; reproduce the original failure rather than asserting unrelated behavior.
- Cover relevant success, rejection, and boundary cases. For persistence changes, assert the resulting database state, including unchanged state after rejection or rollback.
- For protected routes, cover applicable guest, unauthorized, and authorized requests; verify HTTP methods, CSRF where enabled, and RBAC without granting extra permissions to make tests pass.
- For shared lifecycle changes, cover the affected create, update, delete, and restore paths as applicable, including audit and UUID behavior.
- For cross-record transactions, cover partial failure, rollback, and stale state; exercise concurrent operations when locking guarantees are claimed.
- For migration, generator, console, and API changes, cover project-owned contracts and safety checks rather than retesting framework internals.
- Prioritize demographic membership history, transfer, head succession, marriage/death status synchronization, reference integrity, soft delete/restore, and authorization when the change affects them. Do not add unrelated cases or claim planned coverage already exists.

## Isolation and safety

- Verify the effective test connection uses a dedicated test database configured through `TEST_DB_*` and is separate from development and production before fixtures, migrations, or writes.
- Use the test console entry point for test migrations. Preserve the four migration streams and dependency order. Never use `project-migrate/fresh` or `project-rbac-migrate/fresh`.
- Use synthetic data, minimal deterministic fixtures, and test-owned identities. Never copy real resident data or credentials into tests.
- Isolate persistence tests using the existing suite transaction mechanism or an explicit transaction with rollback in `finally`, as appropriate. Check nested transaction behavior and implicit commits; restore modified application state.
- Use valid persisted actor identities for foreign-key-backed audit writes. Keep guest/system audit actor IDs nullable where the application contract permits them.
- Preserve the common unit application's configured identity class and session-free user component. Do not disable audit, authorization, validation, or other application behavior to bypass configuration errors.
- Do not depend on test order, shared mutable data, external internet access, or unnecessary third-party services.

## Verification and reporting

1. Reproduce the failure or establish the relevant baseline where practical.
2. Run syntax checks for modified PHP files and the smallest relevant test.
3. Diagnose environment/bootstrap errors separately from application exceptions and assertion failures.
4. Fix the cause without weakening existing tests or silently changing expected behavior.
5. Run related suites when shared behavior or test infrastructure changes.
6. Review the diff and report the commands, outcomes, and any unverified cases.

Do not mark a test as passed when execution stopped before assertions. Do not mark implementation verification complete when required runtime checks remain blocked. Follow the root repository rules for commits and remote changes.

## Documentation

Update [README.md](README.md) when setup, configuration, suite layout, or execution changes. Keep conceptual rationale in [testing principles](../.agents/testing_principles.md) and implementation progress in the relevant project roadmap.
