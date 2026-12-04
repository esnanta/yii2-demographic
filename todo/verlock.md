# TODO — Project Native Optimistic Locking (verlock)

Status: owner-approved architecture revision, 2026-12-04. Documentation only; implementation and runtime verification pending. This checklist supersedes the no-verlock decision and the custom expected-business-state approach for Stage 17.7.4.4.2. Preserve prior roadmap and verified results in [population-database.md](population-database.md).

## 0. Scope and safety

- [x] Owner approved `verlock` as the standard for all demographic domain tables, including reference and junction tables; no starter-kit or infrastructure changes.
- [x] Owner confirmed database is not in operational use.
- [x] Owner requires console `_gii` updates and preservation of existing models, views, controllers, search models and query classes.
- [ ] Verify local dev branch, working tree, remote HEAD, actual development/test database targets and current schema. Never reset production or accidentally target the test DB.
- [ ] Inventory all eight project schema migrations, seed paths, 16 base/extended/query models, generator allowlists, controllers, forms, search models, fixtures and all mutation paths. Reconcile historical 17-table references with current 16-table schema (family_card removed).
- [ ] Review applicable AGENTS files, design/testing principles and locked Yii2 version source (ActiveRecord, OptimisticLockBehavior, StaleObjectException). Confirm exact native version semantics and compatibility before code changes.
- [ ] Close Stage 17.7.4.4.1 corrected access-test runtime verification or record blocker and baseline; run existing suites before persistence changes.

## 1. Schema contract and development migration strategy

Current scope: religion, education, occupation, nationality, income, disability, province, regency, district, village, resident, family, family_member, resident_disability, marriage, deceased.

- [ ] Confirm integer NOT NULL DEFAULT 0, nonnegative version semantics, column placement before UUID, no redundant index, overflow policy. No version field in business input.
- [ ] Review original project schema migrations and choose the smallest safe migration strategy. Since no operational data exists, prefer revising original project schema migrations and a controlled rebuild if owner approves exact reset targets; otherwise use a reversible additive project migration. Do not rewrite starter-kit migrations or Git history.
- [ ] Update all eight relevant project schema migrations (or one additive migration), preserve FK/index/UUID/audit/soft-delete definitions and seed values. New project domain tables must follow the same contract.
- [ ] Review seed inserts and fixtures for DB default compatibility; preserve stable UUIDs and existing data mappings.
- [ ] Lint migrations and verify rollback/reapply on disposable target. Owner performs any destructive development reset only after target confirmation, following docs/console_project.md; never use project-migrate/fresh or project-rbac-migrate/fresh.
- [ ] Verify all 16 project tables have the correct default, type, nullability and prefix; confirm starter-kit/RBAC/infrastructure schema unchanged. Prepare separate test DB using documented workflow.

## 2. Shared model persistence contract

- [ ] Define native optimisticLock() contract in common/base/BaseActiveRecord.php; review whether behavior is appropriate or explicit expected-version handling is needed for non-HTTP calls. Do not couple shared models to web request state.
- [ ] Validate expected versions strictly (including zero, missing, null, arrays, negative, overflow); prevent arbitrary version assignment on create and generic mass assignment. Preserve submitted version separately when needed, never refresh it implicitly.
- [ ] Ensure atomic version predicate and increment on successful state changes; define no-op behavior and stale no-op rejection explicitly. Map stale exceptions to existing domain error/HTTP conflict conventions without automatic stale retry.
- [ ] Adapt soft delete/restore conditional updates to compare and increment version atomically; preserve audit, deletion lifecycle, rollback state and current guards.
- [ ] Audit all project write paths: instance save/update/insert, save(false), partial writes, updateAll/updateAttributes/counters, seed/import and explicit SQL. Identify legitimate bypasses and ensure runtime writes advance version consistently. Do not add a global generic abstraction without need.
- [ ] Test shared contract using existing concrete project models: insert default, successive updates, independently loaded stale instances, stale delete/restore, rollback/retry, malformed version, partial loads, no-op and non-web calls.

## 3. Console generator (template-first)

- [ ] Inspect console/components/generator/config and _gii model/CRUD generators and templates. Keep starter-kit web Gii and legacy Mootensai untouched.
- [ ] Update generated schema metadata/rules for verlock; keep it internal and exclude it from ordinary editable attributes.
- [ ] Update CRUD templates to carry expected version as hidden input for existing-record edits; handle missing/malformed/stale versions and conflict rendering without silently rebasing stale data.
- [ ] Exclude verlock from ordinary grid/detail/search/filter fields and generated business input; preserve reference options, permissions, validation, translations and existing generation protections.
- [ ] Update generator README and test generator output. Owner runs dry-run previews for all 16 schema base models and CRUD templates; review diffs. Do not run CRUD overwrite.
- [ ] Owner regenerates only schema base models after schema and generator are ready. Review generated diffs; existing extended models/query classes must remain intact. Verify generation is repeatable and preserves custom files.

## 4. Existing model and query adaptation

- [ ] Review and adapt ten master extended models and queries; preserve validation, relation names and existing scopes.
- [ ] Review Resident, Family, FamilyMember, ResidentDisability, Marriage and Deceased models and queries; preserve domain constraints, historical records, custom scopes and relation behavior.
- [ ] Audit ResidentStatusSynchronizer and family transfer/head succession workflows, including derived status writes, direct conditional updates, transaction/savepoint and object state restoration. Preserve pessimistic locks and cross-record consistency; compare expected versions before rebasing state under locks.
- [ ] Ensure all legitimate writes advance affected record versions, including soft delete/restore and derived changes; avoid gratuitous version increments for unchanged records. Verify no loss of existing behavior.

## 5. Existing MVC adaptation (in place, not regeneration)

- [ ] Pilot one master module (Religion): update form hidden version, controller conflict handling, search/grid/detail exclusion and existing RBAC/CSRF behavior; run targeted tests.
- [ ] Adapt remaining nine master modules individually; preserve current custom controllers, views, search models, query classes and pagination/filtering.
- [ ] Adapt Resident, Family, FamilyMember, ResidentDisability, Marriage and Deceased modules individually; preserve AJAX selectors, DepDrop, derived read-only fields, specialized forms, history restrictions, translations and authorization.
- [ ] Review dedicated update/delete/restore, family transfer/change-head and marriage divorce GET/POST workflows for expected version transport and final locked-state checks; identify which source/related records require expected versions. Do not silently replace a stale version with a fresh one.
- [ ] Preserve current form errors and submitted input safely on conflicts; require deliberate reload/review before retry. Verify malformed payloads cannot bypass checks or trigger rendering errors.
- [ ] Review API/frontend and console mutation paths where applicable; do not change unrelated starter-kit CRUD.

## 6. Marriage stale form protection and concurrency

- [ ] Complete Stage 17.7.4.4.2 using native verlock for ordinary update and dedicated divorce; retain history and eligibility checks, death chronology and synchronization.
- [ ] Functional GET(A)/GET(B)/POST(B)/POST(A) tests for update and divorce, missing/malformed version, stale no-op, deleted/changed records, fresh retry and unchanged DB snapshots after rejection.
- [ ] Verify Stage 17.7.4.4.1 access/CSRF regressions with expected-version inputs; retain guest redirect and authenticated denial assertions.
- [ ] Complete Stage 17.7.4.4.3 independent-connection contention, lock timeout, rollback and retry tests, including version restoration and status consistency.

## 7. Verification and closeout

- [ ] Run PHP lint, targeted common unit/functional tests, full common unit, backend and frontend functional suites, relevant acceptance tests. Use explicit PHP CLI output_buffering=65536 for functional suites.
- [ ] Verify all affected existing tests and fixtures without weakening assertions; add coverage for version behavior. Record owner-run commands, counts and actual outcomes, including limitations.
- [ ] Verify generator dry run and custom file preservation; review diff for unrelated changes and starter-kit/RBAC/schema regressions. Manual browser verification remains distinct.
- [ ] Update relevant documentation with implemented behavior only; mark checklist items complete only with evidence and commit hashes. Keep commits small and reversible on dev; verify remote HEAD after approved pushes.
- [ ] Reconcile the original roadmap and resume death registration / soft delete and restore work only after this revision and relevant regressions are verified.
