# TODO — Dummy Transaction Seed

Status: independent dummy seed lifecycle approved by owner, 2026-12-05. Closed on 2026-12-05: dataset implementation, owner migration lifecycle verification and final regression complete for the configured environment. Remaining verification limitations are recorded below. This roadmap does not change the completed foundation scope in [population-database.md](population-database.md) or [verlock.md](verlock.md).

## 0. Scope and safety

- [x] Owner approved synthetic transaction data for functional testing, not representative population statistics.
- [x] Owner approved a dummy dataset with a lifecycle independent of schema and reference data, located in common/migrations/project/dummy as a sibling of db, seed and rbac (revised owner decision).
- [x] Fixed targets: 200 residents (190 WNI, 10 WNA), 60 marriage records, 20 distinct deceased residents, 20 distinct residents with disability.
- [x] Verify dev branch and remote HEAD; dedicated test DB verified by integration tests. Owner executed the development lifecycle. Local working-tree cleanliness and disposable-target confirmation remain operator responsibilities.
- [x] Review applicable AGENTS files, console configuration, existing reference migrations, model helpers, domain synchronizers and tests before implementation.
- [x] Preserve starter-kit, existing project schema/reference/RBAC migrations, generated models and current domain behavior. No new dependency or schema change to domain tables is planned.

## 1. ES.1 — Isolated migration stream

- [x] Add a narrowly scoped Yii migration controller configuration (route: project-dummy-migrate) with an independent prefixed history table and path @common/migrations/project/dummy.
- [x] Keep dummy migrations out of default project-migrate discovery and ordinary setup. Require explicit invocation; use native Yii migration behavior without custom environment or action guards (owner revision).
- [x] Document that native fresh/reset actions must not be used for the dummy route; never use fresh on a shared schema. Document prerequisites and rollback order before any schema rollback.
- [x] Verify console bootstrap/help, migration discovery, independent history and unchanged existing history snapshots in the configured test environment; prefixed table names used throughout. Alternate physical table-prefix configurations were not separately exercised.
- [x] Commit this logical change after targeted verification.

### ES.1 source implementation (2026-12-05)

Controller configuration, fixed migration path/history, dev/test environment guard, action allowlist, CLI override restrictions, documentation and focused console tests are included in this batch. Dataset migrations are not yet present. Static source diff reviewed; local PHP lint, console bootstrap, test execution and database history/discovery verification require owner-side environment. Physical migration checks remain pending.

### ES.1 owner verification and bootstrap correction

Owner reported all three PHP lint checks and console help/bootstrap passed. Both console test runs stopped before assertions (3 errors each): tests/config/console/unit.php required nonexistent tests/config/unit.php. Remove only that stale require; preserve the existing suite configuration and TEST_DB_* override. Native Yii 2.0.55 help enumerates inherited public action methods by reflection, so blocked actions remain visible; retain the execution allowlist rather than customize global help. Runtime rerun and migration history/discovery verification remain pending.

### ES.1 production guard test correction

Owner rerun: console unit config lint passed; configuration isolation and unsafe action/override tests passed. Both runs reported 3 tests / 46 assertions / 1 failure. The production subprocess lacked a Yii application, so Controller::init() could not resolve the request component (exit 255 before exercising the guard). Reviewed tests/README.md, tests/AGENTS.md, ConsoleGeneratorTest, existing common suite bootstrap and tests/bin/yii. Correct only the subprocess: initialize a minimal native console application from the actual console route configuration, without loading environment or DB configuration, and exercise the real routes. Assert no DB component is configured. No further suite/bootstrap/application configuration changes; existing assertions and production guard preserved. Owner rerun recorded below; physical migration stream verification pending.

### ES.1 owner verification (2026-12-05)

Owner reported lint passed and targeted/full console unit suite each passed 3 tests / 47 assertions (same tests, not additive). Physical history/discovery and DB isolation smoke checks remain pending; owner authorized proceeding to household batch.

### ES.1 owner revision — native migration behavior

Owner requested standard Yii migration actions and a separate project controller where needed. Simplify ProjectDummyMigrateController to match ProjectMigrateController: no action allowlist, CLI option filtering or custom environment guard. Preserve configured path/history, optional setup and native actions including create, fresh, mark, redo and to. Fresh remains dangerous on shared schemas and must not be used; this is documented rather than enforced by custom code. Remove superseded guard-specific tests, retain configuration isolation coverage. Previous 3/47 result is historical and does not verify the revised contract. No suite configuration or household migration changes in this revision. Runtime rerun pending.

## 2. ES.2 — Deterministic dataset and resident migration

- [x] Design family profiles in memory before inserting residents; proposed 50 families, varied sizes, one-person and multigenerational households, male/female heads.
- [x] Use deterministic local random generation with a fixed seed and explicit reference date; stable identifiers per dataset/table/record, stable reference lookup ordering, no global RNG side effects or new Faker dependency.
- [x] Resolve required active reference rows by stable UUID or unambiguous semantic keys, not assumed numeric IDs. Validate geographic hierarchy and administrator attribution before writing.
- [x] Insert exactly 200 synthetic residents with unique UUIDs and synthetic identifiers compatible with current validation; exactly 190 WNI and 10 WNA. Vary ages, names, sex, education, occupation, income, religion, documents and nullable fields. Unknown income is NULL, distinct from zero income.
- [x] Coordinate initial and final life/marital status with subsequent legal events. Do not generate contradictory statuses or rely on arbitrary numeric enum values.
- [x] Use safeUp/safeDown and prefixed table names. New rows start at verlock 0 with UTC audit metadata and existing seed attribution convention. Keep migration data independent of mutable application models where practical.
- [x] Verify counts, validation, reference integrity, deterministic output, duplicate/collision handling and rollback ownership.

## 3. ES.3 — Family and membership

- [x] Insert proposed 50 families and membership records using only the generated residents. Baseline: one membership per resident (200 rows); any additional historical memberships must be explicitly counted and tested.
- [x] Resolve existing geographic hierarchy (Aceh / Lhokseumawe / Muara Satu / Batuphat Barat); vary synthetic address, RT/RW and optional fields.
- [x] Ensure exactly one matching head membership per family and consistent family.head_id. Ensure no overlapping periods per resident and valid start/end chronology; align parent names, ages and relationship roles.
- [x] Decide historical membership and deceased membership policy against existing domain behavior; do not invent automatic closure on death. Avoid active heads in initial deceased sample unless a coherent succession scenario is explicitly planned.
- [x] Verify against family membership synchronizer and history protection tests; rollback members before families.

### ES.2–ES.3 household batch source

One atomic household migration is used instead of separate resident/family migrations, to avoid partial household state. Fixed reference date and local Mt19937 generator; stable UUIDs and family-slot numbering, 200 residents/50 families/200 current memberships, 10 WNA spouses, 45 paired households, 15 extra parents. Initial life status alive, marital status NULL pending legal events. Direct migration writes keep schema history independent of mutable ActiveRecord; common unit test validates persisted rows through actual models. Rollback compares expected business fields and refuses missing/changed/deleted rows; resident version may advance through later status migrations and is not reset. A business change that has been reverted exactly is not distinguished by this preflight; external FK references block deletion. Reference resolution must remain valid. Runtime and DB verification pending; no new suite/config changes.

### ES.2–ES.3 owner verification and diagnostic correction

Owner reported both PHP lint checks passed and all 62 existing common tests passed; new household test failed on successful-up assertion (line 52, false rather than null). Targeted --debug confirmed dedicated test DB but did not expose native migration exception output. Capture output locally around expected-success up/down and include it in assertion failure, preserving native return and transaction contracts. No migration/config changes; root cause remains unverified pending diagnostic rerun.

### ES.2–ES.3 audit fixture correction

Owner verified revised native dummy console controller lint/help and console unit 1 test / 9 assertions passed. Household diagnostic identified missing user ID 1 in dedicated test DB. Existing tests/common/fixtures/data/user.php provides webmaster ID 1. Insert only that existing fixture row if absent inside the household test's outer rollback transaction; do not load the entire fixture table, change configuration, grant RBAC roles or alter production migration attribution. Assert expected failure reasons so missing prerequisites cannot masquerade as collision/rollback coverage. Owner rerun pending.

### ES.2–ES.3 owner verification

Owner confirmed lint passed, targeted household test 1 test / 1777 assertions passed, full common unit 63 tests / 7058 assertions passed. No regression failures. Physical console history/discovery remains pending; proceed to approved next batch.

## 4. ES.4 — Resident disability

- [x] Select exactly 20 unique seeded residents deterministically; assign one random active disability reference per resident. No new master rows or duplicate pairs.
- [x] Verify FK validity, unique pairs, audit/version metadata and rollback isolation.

## 5. ES.5 — Marriage

- [x] Generate exactly 60 records; proposed final mix: 35 ongoing legal marriages, 10 divorced, 10 ended by spouse death (completed in ES.6), 5 proposal/engagement-only records.
- [x] Reconcile marriage plan with family profiles, resident ages, WNI/WNA and external-party cases; at least one registered resident per record; distinct parties and coherent names.
- [x] Include optional dates/places, remarriage and mixed-nationality cases without contradictory legal histories. Ensure chronological legal events and no future marriage/divorce.
- [x] Establish correct final status within the atomic event migration; match ResidentStatusSynchronizer semantics, including NULL where history does not establish a status. Do not duplicate general runtime business logic.
- [x] Verify record counts, chronology, history and derived statuses; ensure rollback restores prior seeded resident state safely.

## 6. ES.6 — Deceased

- [x] Generate exactly 20 distinct death records from seeded residents: 10 spouses whose surviving spouses remain alive, 8 older parents, 2 children.
- [x] Ensure birth <= death <= reference date, burial >= death when present, and legal marriage/divorce events do not follow death.
- [x] Reconcile final life status (180 alive, 20 deceased), surviving spouse widowhood and historical marital status with existing synchronizer semantics.
- [x] Preserve valid family membership state and distinguish death from soft deletion.
- [x] Verify final marriage distribution, death uniqueness, derived statuses and safe rollback to intermediate state.

### ES.4–ES.6 event batch implementation

One atomic event migration implements all three dependent datasets; 20 unique disability links, 60 marriages (35 ongoing, 10 ending by death, 10 divorces, five pending), 20 deceased. Death selection deviates from proposed 5 elderly/3 adult split: eight older parents, two children and ten spouses, no heads. Five single heads each have two sequential divorces and a pending external-party proposal. Direct SQL frozen scenario transitions avoid mutable application model dependencies; canonical synchronizer verification checks exact derived states and unchanged versions. Rollback refuses changed event rows or external legal events, restores baseline statuses with incremented versions and leaves membership unchanged. Common unit integration test follows existing household transaction/fixture and diagnostic conventions. Runtime verification pending.

### Owner verification — 2026-12-05

Both targeted dummy tests passed (household 1/1777, events 1/1528). Full common unit 64/8586, console unit 1/9, backend functional 24/3728, frontend functional 3/21: total 92 tests / 12344 assertions; targeted runs are not counted again. Owner ran native dummy up/down all/history/up/up/history on development: both migrations reverted, empty history, both reapplied (200 residents, 50 families, 200 memberships, 20 disabilities, 60 marriages, 20 deaths), repeated up found no new migrations; final history contains both migrations. Dataset remains applied. Baseline commit 4048a45659909f09c7caa91dbb38687b0cd63d96.

## 7. ES.7 — Ownership, rollback and regression

- [x] Apply each migration atomically; fail on unexpected identifier collisions or missing/ambiguous required reference data. Repeated up with recorded history must not duplicate rows.
- [x] Limit writes and rollback to dummy UUIDs. Never truncate tables, disable FK checks, delete unrelated data or rewrite applied reference migrations.
- [x] Design rollback preflight for edited/soft-deleted dummy rows, external dependencies and derived status/version changes; refuse unsafe rollback and report blockers. Each rollback must reverse its own changes in dependency order. Document that a multi-migration up/down is not a single atomic operation.
- [x] Verify clean up, repeated up, down all, reapply, deterministic business dataset, collision/partial rollback and dependency refusal; compare reference, transaction and ordinary migration history row snapshots before/after. No DDL changes; full physical schema metadata comparison was not separately executed.
- [x] Verify audit attribution, initial verlock, status synchronization and deterministic version state on reapply; preserve version increments. UTC timestamps reviewed in source; independent timestamp-format and per-direction increment assertions were not added.
- [x] Add focused automated tests per stage using separate TEST_DB_* target and existing Codeception conventions. Run PHP lint, console bootstrap, targeted tests, affected suites and final regression; preserve explicit PHP output buffering for functional suites.
- [x] Verify normal setup excludes dummy data by configuration; document development/test-only intended use without custom production enforcement.

### Final batch source review

Extended the existing event integration test to check external legal-event refusal, external family FK rollback refusal, unchanged snapshots after each rejection, full reapply business equality by UUID (excluding surrogate IDs and timestamps), and unchanged ordinary migration histories and reference rows. No migration, application or configuration changes. Documented per-migration atomicity, audit prerequisites and recovery limitations. Final runtime regression of the expanded test is pending owner execution.

## 8. ES.8 — Documentation and closeout

- [x] Document actual commands, prerequisites, target safety, dataset counts, deterministic reference date, limitations and rollback in dummy README and docs/console_project.md; update README only where onboarding warrants.
- [x] Implemented explicit commands: php console/yii project-dummy-migrate/up --interactive=0; php console/yii project-dummy-migrate/down all --interactive=0. Confirm disposable target before rollback.
- [x] Review each diff, commit small verified changes in English, push only approved scope to dev without force, verify remote HEAD and provide owner synchronization and grouped verification commands.
- [x] Record actual results, commit hashes, deviations and owner-side verification evidence in this checklist. Do not mark implementation complete solely on static review.

## Proposed file scope

- Existing console controller configuration (exact path to be confirmed during ES.1).
- common/migrations/project/dummy/README.md and focused resident, family/member, resident_disability, marriage and deceased migrations (timestamps assigned at implementation).
- Focused seed verification tests in existing test structure.
- docs/console_project.md; reference seed README remains unchanged unless a cross-reference is necessary.
- This checklist.

## Final closeout — 2026-12-05

Owner verified commit `eb2191595015c6a370cf96dacdc56f4e3c06a819`: PHP lint passed, native console help lists all actions, history contains both dummy migrations, and new reports no pending migrations. Targeted event test 1/1540 and household test 1/1777 passed.

| Suite | Tests | Assertions |
| --- | ---: | ---: |
| Common unit | 64 | 8598 |
| Console unit | 1 | 9 |
| Backend functional | 24 | 3728 |
| Frontend functional | 3 | 21 |
| Total | 92 | 12356 |

No failures or errors in the executed suites. Targeted tests are included in common unit, not added again. The expanded regression confirms external legal-event and family FK refusal, atomic rollback, deterministic reapply and unchanged reference/ordinary history snapshots. Development dataset remains applied (550 seeded rows at last apply). Both migrations remain unchanged since the verified lifecycle.

Verification boundaries: no separate alternate physical table-prefix run, full schema metadata comparison, or independent timestamp-format/per-direction version increment assertions; local working-tree and disposable-target checks remain operator responsibilities. No claim is made about suites outside the four executed suites. These limitations do not block closeout for the agreed development dataset in the configured environment. No additional code or database changes are required.
