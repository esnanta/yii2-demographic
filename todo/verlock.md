# TODO — Project Native Optimistic Locking (verlock)

Status: approved native optimistic locking revision closed for the implemented and verified foundation scope, 2026-12-05. The final owner-run regression at d0acd7b is common unit 62/5281, backend functional 22/3720 and frontend functional 3/21 (87 tests / 9022 assertions). Death and soft-delete/restore stages and Batches 1–3 are complete for their tested scope; see [the foundation closeout in population-database.md](population-database.md#batch-6--foundation-documentation-and-closeout-2026-12-05). Additional physical schema/rollback checks and performance evaluation are excluded by owner decision; manual browser review is deferred. Historical unchecked entries below preserve earlier evidence and limitations, not a mandate to repeat verified work.

Historical status: owner-approved architecture revision, 2026-12-04. VL.2 initial native model contract regression verified; VL.3 model/search and CRUD template preview/regression verified; owner-side base regeneration and diff review pending. End-to-end version integration remains pending. VL.1 source, owner-reported lint/migration up and regression suites passed; physical schema/seed checks and complete rollback evidence pending. This checklist supersedes the no-verlock decision and the custom expected-business-state approach for Stage 17.7.4.4.2. Preserve prior roadmap and verified results in [population-database.md](population-database.md).

## 0. Scope and safety

- [x] Owner approved `verlock` as the standard for all demographic domain tables, including reference and junction tables; no starter-kit or infrastructure changes.
- [x] Owner confirmed database is not in operational use.
- [x] Owner requires console `_gii` updates and preservation of existing models, views, controllers, search models and query classes.
- [ ] Verify local dev branch, working tree, remote HEAD, actual development/test database targets and current schema. Never reset production or accidentally target the test DB.
- [ ] Inventory all eight project schema migrations, seed paths, 16 base/extended/query models, generator allowlists, controllers, forms, search models, fixtures and all mutation paths. Reconcile historical 17-table references with current 16-table schema (family_card removed).
- [x] Review applicable AGENTS files, design/testing principles and locked Yii2 version source (ActiveRecord, OptimisticLockBehavior, StaleObjectException). Static native contract reviewed; project integration/runtime compatibility remains pending.
- [x] Owner verified corrected Stage 17.7.4.4.1 and baseline after VL.1 source changes: access 1/125, common unit 28/936, backend functional 9/826, frontend functional 3/21, all pass.

### VL.0 static inventory and baseline findings (2026-12-04)

- Remote dev HEAD inspected: `7ab28f07203b68f38d266ec305404150aae11d78`. Repository tree is complete. Local branch, working tree, effective database connections and physical schema are not accessible through the GitHub connection.
- Current generator configuration and repository paths agree on 16 domain tables (10 master, 6 transaction), eight schema migrations, two seed migrations and one separate project RBAC migration. No family_card. Located 16 each of base models, extended models, query classes, backend controllers and search models; 96 standard CRUD views plus family/change-head, family-member/transfer and marriage/divorce; FamilyMemberTransferForm and MarriageDivorceForm. Existing API/frontend controller filenames show no dedicated demographic CRUD; complete source-level write-path audit remains pending. Existing shared fixture classes are starter-kit fixtures; inspect synthetic demographic test setup and raw writes before changing persistence.
- High-risk mutation paths identified: BaseActiveRecord::changeDeletedState uses updateAll; FamilyMembershipSynchronizer uses direct membership updates at lines 144, 192 and 194 and insertForHeadSynchronization; ResidentStatusSynchronizer uses Resident::updateAll at line 166; Family::changeHead and FamilyMember::transferTo/closeForTransfer use restricted writes; Marriage update/divorce rebase on locked snapshots; Resident, Deceased, ResidentDisability and master reference protection have custom deletion/restoration or synchronization paths. Both synchronizers restore object snapshots on rollback. This is an initial source inventory, not an exhaustive proof of all write paths.
- Locked dependencies: Yii2 2.0.55 (yiisoft/yii2-framework commit b900eecdb225041a4c4e0f5e0e5336f606a23bdb), Gii 2.2.7, Codeception Yii2 module 1.1.12 and innerbrowser 3.1.3. Read the exact locked BaseActiveRecord, ActiveRecord, OptimisticLockBehavior and StaleObjectException sources. Native updateInternal uses the current lock attribute for the atomic predicate/increment; empty dirty attributes return before the predicate. Native insertInternal only copies persisted assigned attributes and returned primary keys into object state; ensure version 0 is initialized in the object as well as the DB, including save(false) and restricted inserts. Native updateAttributes/bulk updates bypass optimistic locking. Default OptimisticLockBehavior reads web request input and falls back to 0, and its upgrade uses updateAttributes. Owner superseded the initial recommendation: use native Yii2 OptimisticLockBehavior with appropriate native configuration/validation and optimisticLock(); do not duplicate framework behavior. Default fallback and internal-operation compatibility still require verification. Check AuditBehavior timestamp changes and explicit stale no-op handling.
- Console model and CRUD generators both have existing INTERNAL exclusions; extend these rather than duplicating field filtering. Hidden expected version must be rendered explicitly. No generator changes yet.
- MarriageWorkflowAccessCept source already asserts guest AJAX POST 302, exact X-Redirect login URL and unchanged snapshot (lines 69–73); authenticated permission denial still expects 403. Latest owner-reported baseline: common unit 28/936 pass, frontend functional 3/21 pass, MarriageWorkflowCsrfCept 1/25 pass, backend functional 9/723 and access test 1/22 each with one failure before correction; corrected runtime pending. No local repository/vendor/MySQL test environment is available here, so no new PHP or runtime test results.
- Owner-side baseline: verify local dev and clean working tree, effective distinct DB_DSN and TEST_DB_DSN without disclosing credentials, actual 16-table schema, then run targeted MarriageWorkflowAccessCept and complete common unit, backend functional and frontend functional suites using tests/README.md. Do not reset or migrate during baseline verification.

## 1. Schema contract and development migration strategy

Current scope: religion, education, occupation, nationality, income, disability, province, regency, district, village, resident, family, family_member, resident_disability, marriage, deceased.

- [x] Approved schema: integer NOT NULL DEFAULT 0 before UUID, no dedicated index. Nonnegative input and overflow handling remain VL.2 verification; no version field in business input.
- [x] Owner approved revision of original project schema migrations because database is not in operational use. Rebuild targets must still be verified; no starter-kit migration changes or Git history rewrite.
- [x] Source: all eight project schema migrations revised in bc4ad11e; reviewed diff confirms exactly one verlock definition before UUID per migration (16 tables). Existing FK/index/audit/soft-delete definitions unchanged. New project domain tables must follow the same contract.
- [x] Seed source: both project seed migrations explicitly set verlock = 0 and created_by = 1 in 1460f075; reviewed batchInsert column/value alignment, geographic insert and preserved UUIDs/data/skip behavior. Starter-kit seed creates webmaster ID 1 and starter-kit RBAC assigns administrator to ID 1. Seed README updated.
- [ ] Verify seed runtime (53 demographic + 4 geographic on a clean schema) and fixture compatibility. Existing skipped rows are not rewritten; created_by remains nullable for non-seed operations.
- [x] Owner reported PHP lint passed for all eight schema and two seed migration files.
- [ ] Verify rollback/reapply on disposable target; owner reported migration up successful but did not supply separate target/rollback transcripts. Owner performs any destructive development reset only after target confirmation, following docs/console_project.md; never use project-migrate/fresh or project-rbac-migrate/fresh.
- [ ] Verify all 16 project tables have the correct default, type, nullability and prefix; confirm starter-kit/RBAC/infrastructure schema unchanged. Prepare separate test DB using documented workflow.

### VL.1 implementation status (2026-12-04)

Source commits bc4ad11e (schema) and 1460f075 (seed) pushed to dev; reviewed remote diffs. PHP lint, local baseline, project-only rollback/reapply on development and separate test DB, schema/seed checks and regression suites remain pending. No local database operation performed. Do not run project-migrate/fresh; stop on rollback error. Preserve existing models/controllers/views/search/query and generator until their designated stages. Seed safeDown unchanged for compatibility with the old schema during rebuild; review version-aware seed rollback protection before operational use.

### Owner verification update

Owner supplied successful lint for all ten project schema/seed PHP files and reported migration up successful. Attached Codeception log confirms targeted MarriageWorkflowAccessCept 1 test / 125 assertions, common unit 28 / 936, backend functional 9 / 826, frontend functional 3 / 21; all passed. Nonduplicated total 40 tests / 1783 assertions. Debug log confirms functional DB yii2_demographic_test and expected guest 302 with X-Redirect. No new acceptance run. Physical verlock column/seed values, development target and separate rollback/reapply evidence remain unverified. Proceed with VL.2 design; do not claim full VL.1 runtime closeout until these checks are supplied.

## 2. Shared model persistence contract

- [ ] Define native optimisticLock() contract in common/base/BaseActiveRecord.php and integrate native yii\\behaviors\\OptimisticLockBehavior using framework configuration/extension points. No duplicate behavior, validator or lock service. Verify web/non-web and internal operations; reject missing/malformed expected versions rather than relying on default zero fallback.
- [ ] Validate expected versions strictly (including zero, missing, null, arrays, negative, overflow); prevent arbitrary version assignment on create and generic mass assignment. Preserve submitted version separately when needed, never refresh it implicitly.
- [ ] Ensure atomic version predicate and increment on successful state changes; define no-op behavior and stale no-op rejection explicitly. Map stale exceptions to existing domain error/HTTP conflict conventions without automatic stale retry.
- [ ] Adapt soft delete/restore conditional updates to compare and increment version atomically; preserve audit, deletion lifecycle, rollback state and current guards. Source implemented in 9f9c0d84; model tests and regression passed. Domain-wide verification remains pending.
- [ ] Audit all project write paths: instance save/update/insert, save(false), partial writes, updateAll/updateAttributes/counters, seed/import and explicit SQL. Identify legitimate bypasses and ensure runtime writes advance version consistently. Do not add a global generic abstraction without need.
- [ ] Test shared contract using existing concrete project models: insert default, successive updates, independently loaded stale instances, stale delete/restore, rollback/retry, malformed version, partial loads, no-op and non-web calls.

### VL.2 initial implementation (2026-12-04)

- Source commits 9f9c0d84 and 45385bf1: shared native optimisticLock() returns verlock, native OptimisticLockBehavior configured with the instance version (no implicit HTTP fallback), initialization in the existing Yii insertInternal lifecycle including restricted inserts, native NumberValidator guard for invalid or missing model version, verlock excluded from safeAttributes, version predicate and increment on existing conditional soft delete/restore. No duplicate behavior or validator. Native Yii update performs the actual version predicate/increment and raises StaleObjectException.
- Deceased::restoreValidated preserves the new verlock while restoring persisted attributes; necessary compatibility adjustment to avoid a stale object immediately after restore.
- BaseActiveRecordTest adds two Religion-based tests for initial version, restricted insert, mass-assignment protection, native behavior attachment, successive updates, stale update, stale delete and restore (including same deletion state), missing/invalid model version, no-op and rollback/retry. Existing marriage and family success snapshots now assert exactly one version increment before comparing remaining attributes; rejection snapshots remain intact.
- Source diff reviewed; local PHP lint and runtime verification pending. The native instance contract is enabled for all demographic models, but not yet complete end-to-end protection. Existing forms still do not transport expected versions; stale no-op HTTP checks, maximum-version update policy, conflict handling, locked-state rebase checks and direct synchronizer/bulk version writes remain pending. Do not use the default request fallback to zero. Preserve native framework behavior and existing domain contracts in later stages.
- Existing controller/view/search/query and generator files unchanged. AuditBehavior unchanged. No migrations or dependency changes in this stage. Owner must verify actual verlock schema before running this revision.

### VL.2 owner runtime verification and regression correction

- Owner reported successful PHP lint for all nine changed PHP files. Initial runtime failed at native OptimisticLockBehavior attachment because the test schema did not expose verlock. Test project rollback succeeded (10 migrations); reapply created all eight schema migrations but seed failed on the administrator foreign key (user ID 1 missing). After the recommended test database recovery, model tests ran successfully; exact final rebuild transcript and physical schema/seed verification remain pending.
- Owner-reported rerun: BaseActiveRecordTest 5 tests / 132 assertions passed; common unit 30 / 1000 passed (including FamilyConcurrencyTest); backend functional 9 / 826 with one failure in MarriageDivorceCept, solely the reported snapshot mismatch verlock 0 -> 1 after successful divorce. Frontend functional was not reached because commands were chained with &&.
- Commit 4981e6a corrects the missed successful-divorce snapshot assertion: require exactly one version increment before comparing all other previously protected attributes. Rejection snapshots unchanged. No application changes. Targeted functional test and full regression rerun pending; do not close VL.2 or start VL.3 until verified. HTTP expected-version and synchronizer integration remain pending as previously documented.

### VL.2 final regression evidence

Owner reported corrected MarriageDivorceCept lint and targeted 1/53 pass, common unit 30/1000, backend functional 9/833, frontend functional 3/21, all passed (42 tests / 1854 assertions excluding duplicated targeted runs). Initial shared model contract regression verified; remaining HTTP, stale no-op, maximum-version and synchronizer checks are deferred to their designated stages. Physical schema and seed audit still pending.

## 3. Console generator (template-first)

- [x] Inspect console/components/generator/config and _gii model/CRUD generators and templates. Keep starter-kit web Gii and legacy Mootensai untouched.
- [x] Update generated schema metadata/rules for verlock; keep it internal and exclude it from ordinary editable attributes. Preview verified; actual regeneration remains below.
- [ ] Update CRUD templates to carry expected version as hidden input for existing-record edits; handle missing/malformed/stale versions and conflict rendering without silently rebasing stale data.
- [x] Exclude verlock from ordinary grid/detail/search/filter fields and generated business input; preserve reference options, permissions, validation, translations and existing generation protections.
- [ ] Update generator README and test generator output. Owner runs dry-run previews for all 16 schema base models and CRUD templates; review diffs. Do not run CRUD overwrite.
- [ ] Owner regenerates only schema base models after schema and generator are ready. Review generated diffs; existing extended models/query classes must remain intact. Verify generation is repeatable and preserves custom files.

### VL.3 first tranche

- [x] Owner approved grouped model generation, search-only commands and protected application-owned files.
- [x] Source commits 61c19753 and d0fda6f9: add verlock to both INTERNAL lists; require schema column; group base, extended, query and search with separate approvals; reuse CrudGenerator search.php for missing search files; add search/search-all/search-group; protect existing search files even on CRUD overwrite; reject noninteractive writes; explicitly restrict generated sort attributes. Existing application files untouched.
- [x] Source commit 9b141a53 adds ConsoleGeneratorTest covering previews for 16 tables, verlock metadata/rules, identical search-only and full CRUD search rendering, and unchanged existing model/query/search file hashes.
- [x] Run lint, focused generator test, model-all/search-all/search-group/CRUD previews; confirm existing custom files unchanged.
- [ ] Verify missing-file creation and separate confirmations in an isolated disposable checkout (including refusal, noninteractive rejection and repeated generation).
- [ ] Complete VL.3 CRUD optimistic locking templates (hidden expected version, update/delete conflict behavior); do not regenerate existing MVC. Review and approve base generation only after dry-run evidence.

### VL.3 native Gii introspection compatibility correction

Owner reported all six PHP lint checks passed but ConsoleGeneratorTest failed before generation completed: native Gii 2.2.7 generateRelationName() instantiates its configured abstract base class against the first relation-bearing table in the entire schema, which can be a starter-kit table without verlock. Native OptimisticLockBehavior then rejects attachment. Subsequent dry runs were not reached.

Owner approved a generator-only correction: temporarily use native yii\db\ActiveRecord during parent::generateRelations(), restore the configured demographic base class in finally, retain existing template inheritance and verlock schema guard. No vendor, application model or migration changes. Extend preview test to compare existing relation declarations and generated inheritance for all 16 tables. Local lint, relation equivalence, focused test and dry runs remain pending; no base regeneration authorized yet.

### VL.3.6 generated CRUD expected-version contract

Owner verified correction 17222d4: two lint checks pass, ConsoleGeneratorTest 1/353 passes, model-all previews 16 base overwrites and preserves 16 each extended/query/search files; search-all/group preserve 16/10/6; CRUD master 60 skipped / 20 unchanged and transaction 36 skipped / 12 unchanged, no creates or overwrites. No actual regeneration yet. Missing-file creation and interactive refusal tests remain pending.

- [x] Source f351b9c: generated update forms carry nested hidden verlock; generated grid/detail delete links submit top-level verlock through Yii data-params. After RBAC check, generated controller validates submitted scalar integer via native NumberValidator, rejects missing/malformed with 400 and mismatched version with 409, catches native stale exception and checks persisted version when a successful no-op leaves version unchanged.
- [x] Verify generated source syntax and expected-version transport with ConsoleGeneratorTest and dry runs; run common/backend/frontend regression. Template checks are not live HTTP tests. Actual generated controller behavior, domain snapshot rebasing and synchronizer version advancement still require VL.4/VL.5 integration and tests. Existing application files unchanged.
- [ ] Owner reviews and regenerates base models only after verification. Do not overwrite existing MVC.

### VL.3.8 owner verification and regeneration gate

Owner reported all five lint checks and ConsoleGeneratorTest 1/625 passed after CRUD template changes; common unit 31/1625, backend functional 9/833, frontend functional 3/21 passed (43 tests / 2479 assertions, excluding duplicated targeted test). Model-all dry run lists exactly 16 base overwrites and preserves all 48 extended/query/search files; CRUD master 60 skipped / 20 unchanged, transaction 36 skipped / 12 unchanged. No actual writes reported. Proceed with owner-side interactive generator/model-all for base models only, review git diff and confirm repeat preview shows 16 unchanged, then lint and rerun suites. Do not regenerate existing CRUD or manually edit generated base files. Live HTTP and domain write integration, physical schema/seed audit, and isolated missing-file/confirmation checks remain open. Generated diff must be reviewed before commit.

## 4. Existing model and query adaptation

- [ ] Review and adapt ten master extended models and queries; preserve validation, relation names and existing scopes.
- [ ] Review Resident, Family, FamilyMember, ResidentDisability, Marriage and Deceased models and queries; preserve domain constraints, historical records, custom scopes and relation behavior.
- [ ] Audit ResidentStatusSynchronizer and family transfer/head succession workflows, including derived status writes, direct conditional updates, transaction/savepoint and object state restoration. Preserve pessimistic locks and cross-record consistency; compare expected versions before rebasing state under locks.
- [ ] Ensure all legitimate writes advance affected record versions, including soft delete/restore and derived changes; avoid gratuitous version increments for unchanged records. Verify no loss of existing behavior.

### VL.4.1–VL.4.2 first tranche

- Owner reported interactive regeneration of 16 base files and preservation of 48 extended/query/search files, lint 16 files, targeted generator 1/625, common 31/1625, backend 9/833, frontend 3/21 passed. Local generated diff, repeat dry run and owner commit/push remain unverified.
- Reviewed method inventory of all ten master models and query classes: no custom persistence write methods beyond inherited reference protection; preserve their existing validation, queries and reference options.
- Owner approved persistence ownership: native instance update preferred, explicit version increments on necessary direct writes allowed, no global updateAll override, preserve tested BaseActiveRecord::changeDeletedState unchanged.
- Replace resident status direct update with native instance update populated from the locked row, retaining the restricted status/audit field list, no-op guard, and transaction. Test native version increment, audit, no-op refresh and stale ordinary resident write.
- Partial Resident::refreshDerivedStatuses currently refreshes status/audit only; deliberately do not silently adopt a newer version on a partially refreshed instance. Review safe refresh semantics and callers in subsequent tranche. Family direct writes, locked source rebasing, overflow and rollback after derived writes remain pending. Local tests pending.

### VL.4.2a regression correction and VL.4.2b soft-delete evaluation

- Owner reported ResidentStatusSynchronizerTest 3/126 passed, but common unit 32/1572 had two stale exceptions (MarriageTest, ResidentIntegrityTest) and one stale soft-delete assertion failure (DeceasedTest). Backend/frontend were not reached.
- Correction 10a2a5f9 preserves existing assertions and tests stale rejection plus unchanged persisted state before explicit refresh/new operations. ResidentIntegrityTest refreshes before domain guard checks so reference and birth-date protection are tested independently of version conflicts. DeceasedTest verifies the two version increments even when life status returns to its initial value. No application source change. Runtime verification pending.
- Owner requested evaluation of BaseActiveRecord::changeDeletedState separately. Retain existing conditional updateAll implementation: native updateInternal does not directly include the additional is_deleted predicate and would introduce update lifecycle events into the soft-delete/restore contract. Existing explicit audit/version handling is already centralized in persistence layer; no refactor justified solely for uniformity. Revisit only if a demonstrated need and equivalent atomicity/event/object-state guarantees are established. Shared persistence regression remains pending.
- Do not proceed to FamilyMembershipSynchronizer until corrected common and backend/frontend regression suites pass.

### VL.4.2d backend regression correction

- Owner verified all three lint checks and targeted MarriageTest 1/29, ResidentIntegrityTest 1/14, DeceasedTest 2/40, BaseActiveRecordTest 5/132 and ResidentStatusSynchronizerTest 3/126. Full common unit suite passed 32/1654. Backend functional suite reached 9 tests / 829 assertions with two failures in successful divorce resident snapshots (expected version 1, actual 2); frontend was not reached.
- Commit 5588f99 explicitly asserts exactly one version increment per affected resident in MarriageWorkflowAccessCept and MarriageWorkflowCsrfCept before excluding verlock from successful-operation snapshot comparisons. All rejected-request and unrelated-record assertions remain intact. No application source changes.
- Local lint, targeted backend functional tests and full common/backend/frontend regression remain pending. Proceed to VL.4.3 only after verification.

### VL.4.2e verified baseline and VL.4.3 family membership persistence

- Owner verified both backend lint checks, targeted access 1/128 and CSRF 1/28, common unit 32/1654, backend functional 9/837 and frontend functional 3/21 passed (44 tests / 2512 assertions without duplicate targeted runs). VL.4.2 regression complete.
- Source commit 7ce721c replaces three direct FamilyMember updateAll paths in FamilyMembershipSynchronizer with native instance persistence hydrated from existing locked rows. FamilyMember::updateForHeadSynchronization is an internal counterpart to insertForHeadSynchronization, requires a persisted instance and active transaction, rejects unrelated dirty attributes, and invokes parent update to avoid recursion. Native audit and optimistic locking own metadata; existing no-op guard, locking reads, reconciliation, and rollback boundaries remain intact.
- Extended FamilyMembershipSynchronizerTest and FamilyHeadSuccessionTest to cover same-day role changes, historical period closure (including deceased former head), new version zero, stale annotation rejection, no-op preservation, audit and failed succession snapshot rollback. Runtime lint, targeted family tests (including independent-connection concurrency) and full regression pending. Internal extension point relies on the caller holding the existing row locks; it is not an HTTP entry point.
- Locked source version checks before rebasing, transfer and further head succession checks, overflow and additional rollback coverage remain pending in subsequent VL.4 substages. No change to BaseActiveRecord::changeDeletedState, schema, generated files or existing MVC.

### VL.4.3 verified and VL.4.4 locked source version checking

- Owner verified four lint checks, family synchronizer 1/37, succession 1/28, transfer 2/58, independent-connection concurrency 1/73, common 32/1669, backend 9/837 and frontend 3/21 (44 tests / 2527 assertions). VL.4.3 complete.
- e55a11b adds shared BaseActiveRecord::matchesLockVersion and reuses validation in beforeSave; changeDeletedState remains untouched. Comparison is non-mutating, validates both versions, and accepts equivalent integer/string values.
- 9374175 checks source version under existing row locks before callbacks or transfer hydration. Keeps existing deletion/head guards and native final CAS. Default stale result is false; ordinary Family, FamilyMember and Deceased updates retain StaleObjectException, Marriage update adds marriage_date error, divorce uses existing fallback, changeHead handles stale exceptions as head_id errors, transfer uses family_id error. No automatic refresh or retry.
- d8eda03 adds ABA, stale no-op, missing version, snapshot/object-state and valid fresh operation assertions for marriage and transfer, plus stale header annotation coverage. Existing tests retained. Runtime lint and regression pending. Ordinary non-synchronized no-op and overflow handling, further workflow and rollback coverage remain for subsequent stages. Generated base model commit and physical schema/seed audit remain unverified.

### VL.4.4f regression failure and VL.4.4g native Yii2 review

- Owner verified 11 lint checks, BaseActiveRecordTest 6/152, MarriageDivorceTest 4/197, MarriageHistoryProtectionTest 1/168 and FamilyMemberTransferTest 2/66. FamilyHeadSuccessionTest failed at line 62 with getAttributes() on null; subsequent suites were not reached.
- Reviewed upstream Mootensai OptimisticLockValidator (comparison-only validation, not an atomic locking engine) and Yii2 2.0.55 Transaction savepoint semantics. Yii2 remains authoritative; no Mootensai dependency or custom behavior/validator.
- Confirmed the stale callback was invoked after rollback, so a thrown exception entered the existing catch block and rolled back the still-active outer transaction. a64857e invokes the callback before rollback in both synchronizers, allowing the existing catch block to handle exceptions once; comments explain the purpose and forbid writes or transaction management in callbacks. Added family outer transaction level/existence assertions. a315676 adds a corresponding stale Deceased update test with persisted/object snapshots and transaction-level assertions.
- Retain the existing optional callback and native version mechanism; avoid additional transaction abstractions. Finish runtime verification of this narrow fix before consolidating version validation or other refactoring. BaseActiveRecord::changeDeletedState and controller templates remain unchanged. Public validation consolidation is a separate review item; HTTP adaptation remains VL.5.
- Targeted tests and full common/backend/frontend regression pending.

### VL.4.4f verified and VL.4.4g validation consolidation

- Owner verified four lint checks, FamilyHeadSuccessionTest 1/37, ResidentStatusSynchronizerTest 4/136, FamilyMembershipSynchronizerTest 1/37 and FamilyConcurrencyTest 1/73. Full common unit 35/1740, backend functional 9/837 and frontend functional 3/21 passed (47 tests / 2598 assertions without double-counting targeted tests). Nested stale callback rollback correction verified.
- Commit f9272e8 consolidates version validation in BaseActiveRecord::isValidLockVersion() using native NumberValidator and one private MAX_LOCK_VERSION constant. beforeSave, matchesLockVersion and changeDeletedState reuse it. Soft-delete/restore retain the existing atomic state/version predicate, audit, increment and boolean contract; only validation is simplified.
- Added boundary coverage for valid/invalid versions, maximum-version rejection and successful soft-delete/restore from maximum minus one, including unchanged database and object snapshots on rejection. Runtime verification pending. No new validator, behavior, service or transaction abstraction; no changes to synchronizers or MVC. Controller/generator reuse remains VL.5, ordinary native-update overflow/no-op handling remains VL.4.9.
- Close VL.4.4g after lint, targeted BaseActiveRecordTest and full regression pass; then proceed to VL.4.5 without speculative refactoring.

### VL.4.4g verified; VL.4.5 family head succession review

- Owner verified both lint checks, BaseActiveRecordTest 7/187, common unit 36/1775, backend functional 9/837 and frontend functional 3/21 (48 tests / 2633 assertions). VL.4.4g complete.
- Owner explicitly requested avoiding excessive version-limit logic for demographic data. Retain the already tested simple integer validation and soft-delete guard; do not implement additional overflow handling, rollover, version reset or recovery infrastructure. Earlier pending overflow-development notes are superseded; VL.4.9 is limited to practical stale/no-op consistency where required.
- VL.4.5 review found existing Family::changeHead and FamilyMembershipSynchronizer already implement native versioned writes, expected-version checks, historical preservation, locking and atomic rollback. No application changes justified. Commit 472e22e extends existing FamilyHeadSuccessionTest with exact header version increment in current/old/persisted state and unchanged header/membership snapshots after rejected succession.
- Lint and targeted family succession/concurrency plus full regression pending. Continue reviewing VL.4.6 onward against existing coverage; do not duplicate implemented logic or add speculative infrastructure. HTTP expected-version transport remains VL.5.

### VL.4.5 verified and VL.4.6 family member transfer review

- Owner verified lint, FamilyHeadSuccessionTest 1/42, FamilyConcurrencyTest 1/73, common unit 36/1780, backend functional 9/837 and frontend functional 3/21 (48 tests / 2638 assertions). VL.4.5 complete.
- Reviewed FamilyMember::transferTo, closeForTransfer and existing concurrency/ABA coverage. Existing locking read, expected-version comparison before hydration, native source update and successor insert, history protections and transaction boundaries already satisfy the model-layer transfer requirements. No application logic change justified.
- Commit ea7e8af adds eight assertions to existing FamilyMemberTransferTest: unchanged current/old/persisted source state after failed transfer to deleted family, exact source version increment in current/old/persisted state, successor initial version zero, and unchanged membership snapshot after repeated rejected transfer. Existing tests preserved.
- Lint, targeted transfer and concurrency tests, full regression pending. HTTP form version transport remains VL.5. Next review VL.4.7 marriage update/divorce against existing coverage; avoid redundant implementation.

### VL.4.6 verified and model-layer closeout review

- Owner verified transfer lint, FamilyMemberTransferTest 2/74, FamilyConcurrencyTest 1/73, common 36/1788, backend 9/837, frontend 3/21 (48 tests / 2646 assertions). VL.4.6 complete.
- VL.4.7 review: existing Marriage update/divorce locked version checks, ABA/no-op rejection, history policy, native persistence and resident synchronization are covered by the verified baseline. No additional application changes required. Deceased and ResidentDisability already use shared versioned persistence; ordinary HTTP no-op handling remains VL.5, independent marriage contention and stale form tests remain VL.6. Do not add speculative overflow handling.

## 5. Existing MVC adaptation (in place, not regeneration)

- [x] Pilot one master module (Religion): update form hidden version, controller conflict handling, search/grid/detail exclusion and existing RBAC/CSRF behavior; run targeted tests.
- [x] Adapt remaining nine master modules individually; preserve current custom controllers, views, search models, query classes and pagination/filtering.
- [x] Adapt Resident, Family, FamilyMember, ResidentDisability, Marriage and Deceased modules individually; preserve AJAX selectors, DepDrop, derived read-only fields, specialized forms, history restrictions, translations and authorization.
- [ ] Review dedicated update/delete/restore, family transfer/change-head and marriage divorce GET/POST workflows for expected version transport and final locked-state checks; identify which source/related records require expected versions. Do not silently replace a stale version with a fresh one.
- [ ] Preserve current form errors and submitted input safely on conflicts; require deliberate reload/review before retry. Verify malformed payloads cannot bypass checks or trigger rendering errors.
- [ ] Review API/frontend and console mutation paths where applicable; do not change unrelated starter-kit CRUD.

### VL.5.1 Religion MVC pilot

- 5324bdb adapts Religion controller and existing form/grid/detail/search in place. Shared BaseController::requireExpectedVersion uses existing BaseActiveRecord validation/comparison; authorization precedes version checking; malformed/missing 400, mismatch/native stale 409. Fresh no-op checks persisted version after save; no automatic rebase. Grid/detail POST data-params and update hidden input transport the version; create unchanged. Search explicitly allows id/title/description sorting only.
- db24a4e aligns the CRUD controller generator with the inherited helper now, avoiding incompatible private method redeclaration; generator test checks no duplicated validator/helper. No existing controllers regenerated.
- 004d425 adds ReligionOptimisticLockCept for two loaded forms, stale/no-op/missing/malformed update, CSRF, fresh update/no-op, grid/detail delete payload, search exclusion and stale/malformed/fresh delete with database snapshots. Existing DemographicAccessCept covers RBAC/method restrictions. Runtime lint and targeted functional/generator checks pending; browser JavaScript interaction and independent-connection race at the no-op check not yet exercised.
- Owner requested targeted tests for narrow changes and full regression only at final stage or for broad/shared changes. Root AGENTS updated. Proceed with remaining master modules after pilot verification.

### VL.5.1 verified and VL.5.2 remaining master modules

- Owner verified all nine lint checks, ConsoleGeneratorTest 1/641, ReligionOptimisticLockCept 1/63 and DemographicAccessCept 1/14. Religion pilot complete; no full suite run at this narrow gate.
- 506aa33 (Education, Occupation, Nationality), 5db0ed0 (Income, Disability, Province), 8594d0e (Regency, District, Village) adapt existing controller, search, form, grid and detail files in place (45 PHP files). Reuse the Religion contract and shared BaseController helper. Preserve existing geographic options/actions, reference protection, RBAC and business validation; no change to shared persistence or ActionColumn. Explicit sort attributes retain business columns and existing default order.
- a64b58d adds one loop-based MasterOptimisticLockCept covering all nine modules, including hidden update version, missing/stale update, successful version increment, search exclusion, grid/detail delete version, stale/fresh delete and snapshots. Income fixture temporarily hides existing active ranges with fixture-only writes and restores their deletion flags in finally; child geographic fixtures processed before parents. Existing Religion test covers malformed payload, CSRF and fresh no-op contract. Runtime checks pending.
- Because nine modules are changed together, run lint of the 46 modified PHP files, targeted MasterOptimisticLockCept and relevant reference/geographic tests, then broad common/backend/frontend regression. Browser JavaScript interaction remains separate. Proceed to Resident after verification.

### VL.5.2 verified and VL.5.3 Resident MVC adaptation

- Owner verified all 46 lint checks, MasterOptimisticLockCept 1/217, common unit 36/1804, backend functional 11/1117 and frontend functional 3/21 (50 tests / 2942 assertions). All ten master modules verified; VL.5.2 complete.
- b927b9b adapts Resident controller, search, form, grid and detail in place using the verified Religion pattern. Preserve reference options and reference-search endpoint, derived read-only statuses, search status filters and existing reference/death guards. No geographic dependent dropdown exists in the Resident form; family geography remains outside this change. No domain/persistence changes or regeneration.
- 5561cb8 adds ResidentOptimisticLockCept covering missing version, stale update/delete after derived life-status change, fresh correction with forged internal/status fields ignored, invalid birth-date rejection, referenced resident deletion rejection, fresh delete after death soft deletion, grid/detail version transport and search exclusion. Existing DemographicAccessCept covers unauthorized deletion; Religion pilot covers common malformed/CSRF/no-op contract.
- Runtime lint and targeted ResidentOptimisticLockCept, DemographicAccessCept, ResidentIntegrityTest, ResidentMassAssignmentTest and ResidentStatusSynchronizerTest pending. Full regression deferred until broader changes/final gate. Browser JavaScript and independent-connection HTTP race remain unverified. Proceed to Family/FamilyMember only after targeted verification.

### VL.5.3 verified and VL.5.4 Family / FamilyMember MVC adaptation

- Owner verified six lint checks, ResidentIntegrityTest 1/14, ResidentMassAssignmentTest 1/4, ResidentStatusSynchronizerTest 4/136, ResidentOptimisticLockCept 1/45 and DemographicAccessCept 1/14 (8 targeted tests / 213 assertions). VL.5.3 complete.
- 78580b1 adapts both existing controllers, search models, update forms, grid/detail delete links and dedicated change-head/transfer forms in place. Shared expected-version validation runs after authorization and before mutation. Dedicated forms submit verlock under their existing form names, read separately from business fields; existing expected_head_id, eligibility, geography, reference options, history and lock-timeout handling retained. Stale workflow false results are checked against persisted version for HTTP 409; native stale exceptions mapped to 409. No domain or shared persistence changes.
- 4366efb updates existing history/access/CSRF functional payloads with expected versions so they continue testing their original guards rather than failing the new version precondition.
- e2daef1 adds FamilyOptimisticLockCept for both ordinary and dedicated forms, missing/malformed workflow versions, annotation-induced stale workflow/update/delete rejection, unchanged snapshots, detail delete parameters, fresh succession/transfer and successor version zero, search exclusion. Existing model-layer tests cover native writes, successful soft deletion where applicable, history and transaction consistency. Grid rendering and fresh ordinary deletion not separately exercised by this new test; browser JavaScript and HTTP race remain unverified.
- Runtime lint and targeted FamilyOptimisticLockCept, FamilyHistoryProtectionCept, FamilyWorkflowAccessCept, FamilyWorkflowCsrfCept, FamilyHeadSuccessionTest, FamilyMemberTransferTest and FamilyConcurrencyTest pending. Full regression deferred until broader/final gate.

### VL.5.4 verified and VL.5.5 ResidentDisability / Deceased

- Owner verified 16 lint checks, FamilyHeadSuccessionTest 1/42, FamilyMemberTransferTest 2/74, FamilyConcurrencyTest 1/73, FamilyOptimisticLockCept 1/74, FamilyHistoryProtectionCept 1/92, FamilyWorkflowAccessCept 1/384 and FamilyWorkflowCsrfCept 1/48 (8 targeted tests / 787 assertions). VL.5.4 complete.
- fc7c905 adapts ResidentDisability and Deceased controllers, search, form, grid and detail in place. Existing create-or-restore operation reads the current deleted record and uses atomic versioned restore, retains original attributes and requires update permission; no dedicated restore endpoint or create-form version added.
- e435ec6 adds DisabilityDeathOptimisticLockCept for CRUD, restoration, ABA rejection and related resident status/version consistency.
- Owner verified 11 lint checks, ResidentDisabilityTest 1/27, DeceasedTest 2/40, ResidentStatusSynchronizerTest 4/136, DisabilityDeathOptimisticLockCept 1/84 and ResidentOptimisticLockCept 1/45 (9 targeted tests / 332 assertions). VL.5.5 complete.

### VL.5.6 Marriage MVC adaptation

- b16860a adapts Marriage controller, search, ordinary form, grid/detail delete and dedicated divorce form in place. Reuses shared expected-version validation after authorization, preserves history protection, eligibility, native locking and synchronizer behavior. On failed ordinary save or divorce, a persisted version comparison handles the existing boolean stale-result contract; no domain changes. Missing/malformed version returns 400, stale returns 409, valid business errors retain existing form rendering.
- dba4fcd adapts the four existing marriage functional tests to submit expected versions, including the hidden field assertion and date-validation cases, without removing history, RBAC, CSRF or guest redirect coverage.
- Targeted lint and existing marriage functional/unit tests pending. Dedicated two-form stale update/divorce coverage, malformed version cases and independent-connection contention remain VL.6, not yet verified. Final generator alignment and broad MVC regression remain VL.5.7–5.8.

### VL.5.6 verified and VL.5.7 final generator alignment

- Owner verified ten lint checks, MarriageTest 1/29, MarriageDivorceTest 4/197, MarriageHistoryProtectionTest 1/168, MarriageDivorceCept 1/53, MarriageHistoryProtectionCept 1/85, MarriageWorkflowAccessCept 1/128 and MarriageWorkflowCsrfCept 1/28 (10 targeted tests / 688 assertions). All sixteen modules have passed their individual MVC verification gates.
- Reviewed console project model and CRUD generators, shared BaseController contract, configured grid/form/detail/search templates and console preservation policy. Existing native lock metadata, internal field exclusion, hidden version, versioned POST delete and inherited HTTP validation already meet the generic CRUD contract. No changes justified to model generator, form/grid/detail/search templates or console overwrite policy.
- 156a428 aligns generated update failure handling with Marriage's boolean stale-result contract: compare persisted version after unsuccessful save/load and return HTTP 409 on mismatch; unchanged version retains ordinary validation errors. Existing success/no-op checks and native exception handling retained. Extend ConsoleGeneratorTest to hash existing controllers and all existing PHP views (including dedicated workflows) before previews and verify preservation plus generated version transport/exclusion and both persisted-version checks.
- Generic CRUD is scaffolding, not a replacement for application-owned history restrictions, dedicated divorce/transfer/change-head actions, create-or-restore logic, reference selectors or custom search filters. Do not regenerate existing MVC.
- Lint, targeted ConsoleGeneratorTest and read-only model/search/CRUD dry runs pending. Broad regression belongs to VL.5.8; independent marriage contention and stale form checks remain VL.6. Previously generated base-model commit and physical schema/seed audit still lack explicit confirmation.

## 6. Marriage stale form protection and concurrency

- [x] Complete Stage 17.7.4.4.2 using native verlock for ordinary update and dedicated divorce; retain history and eligibility checks, death chronology and synchronization.
- [x] Functional GET(A)/GET(B)/POST(B)/POST(A) tests for update and divorce, missing/malformed version, stale no-op, deleted/changed records, fresh retry and unchanged DB snapshots after rejection.
- [x] Verify Stage 17.7.4.4.1 access/CSRF regressions with expected-version inputs; retain guest redirect and authenticated denial assertions.
- [x] Complete Stage 17.7.4.4.3 independent-connection contention, lock timeout, rollback and retry tests, including version restoration and status consistency.

### VL.5.7 verified, base model review, and VL.6 implementation

- Owner verified two lint checks, ConsoleGeneratorTest 1/1095, model-all dry run 16 unchanged base models and 48 preserved custom model/query/search files, search-all 16 preserved, master CRUD 60 skipped/20 unchanged and transaction CRUD 36 skipped/12 unchanged. No files created or overwritten. VL.5.7 complete.
- Owner pushed d04a2c8; reviewed all sixteen base model patches, each adds only verlock PHPDoc and attribute label. Base regeneration commit gate complete. Owner directed continuation to VL.6; latest full MVC regression output was not supplied, so VL.5.8 full regression remains pending and will be combined with VL.7.
- 52c97a5 adds MarriageOptimisticLockCept: two GET snapshots for ordinary update and divorce, malformed/missing versions, stale annotation/no-op/divorce/delete, fresh no-op and reviewed retry, successful divorce with both resident version increments, current delete payloads, successful deletion and subsequent 404 with unchanged snapshots.
- dbb1169 adds MarriageConcurrencyTest using the existing FamilyConcurrencyTest pattern: dedicated test database and InnoDB checks, separate connection IDs, committed synthetic fixtures, one-second lock timeout, blocked update and divorce source/party locks, object current/old attribute preservation, two-connection persisted snapshots, stale competing update/divorce rejection, successful retry and status/version checks. Cleanup restricted to fixture IDs and session timeout restored. Existing injected post-write failure/rollback coverage in MarriageDivorceTest retained.
- No production logic changed. Runtime lint and targeted tests pending. Independent connection test uses deterministic held-lock contention, not parallel HTTP requests or an induced deadlock; browser JS and physical schema/seed audit remain outstanding. Existing Stage 17.7.4.4.1 RBAC and CSRF tests passed during VL.5.6. Mark VL.6 complete only after runtime evidence.

### VL.6 runtime verification

- Owner verified both lint checks, MarriageConcurrencyTest 1/72, MarriageDivorceTest 4/197, MarriageOptimisticLockCept 1/95, MarriageWorkflowAccessCept 1/128 and MarriageWorkflowCsrfCept 1/28 (8 tests / 520 assertions). VL.6 complete for the specified functional and deterministic independent-connection scenarios.

## 7. Verification and closeout

### VL.7 owner verification evidence

- Owner reported clean dev working tree before and after regression, successful git diff --check and local HEAD matching origin/dev at 79865e8.
- Full common unit 37/2330, backend functional 15/1415, frontend functional 3/21 all passed (55 tests / 3766 assertions). VL.5.8 and VL.7 full regression complete.
- Seed audit screenshot shows 57/57 rows in initial state (verlock 0, created_by 1, is_deleted 0): religion 7, education 10, occupation 14, nationality 2, income 7, disability 13, province/regency/district/village 1 each. Screenshot does not identify database target; do not infer both databases were audited.
- Physical column metadata on both targets, separate rollback/reapply evidence, browser verification and isolated generator missing-file/confirmation checks remain outstanding. No new application logic required by these results.


- [ ] Run PHP lint, targeted common unit/functional tests, full common unit, backend and frontend functional suites, relevant acceptance tests. Use explicit PHP CLI output_buffering=65536 for functional suites.
- [ ] Verify all affected existing tests and fixtures without weakening assertions; add coverage for version behavior. Record owner-run commands, counts and actual outcomes, including limitations.
- [ ] Verify generator dry run and custom file preservation; review diff for unrelated changes and starter-kit/RBAC/schema regressions. Manual browser verification remains distinct.
- [ ] Update relevant documentation with implemented behavior only; mark checklist items complete only with evidence and commit hashes. Keep commits small and reversible on dev; verify remote HEAD after approved pushes.
- [ ] Reconcile the original roadmap and resume death registration / soft delete and restore work only after this revision and relevant regressions are verified.

### Foundation closeout — Batch 6 (2026-12-05)

- [x] Record the latest regression baseline and link the consolidated population roadmap. Earlier VL.7 evidence and subsequent verified transaction stages remain applicable to their respective scopes.
- [x] Record owner-approved exclusions: additional physical database verification and performance evaluation are not required for this closeout; browser verification remains deferred. Do not mark these checks as passed.
- [x] Preserve the approved native verlock contract and existing custom MVC. No application changes, regeneration or new runtime tests are required for the documentation-only closeout.
