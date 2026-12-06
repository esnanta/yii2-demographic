# TODO — Resident XLSX Import

Status: owner-approved functional scope, 2026-12-06. Batch 4 targeted owner-local persistence verification passed; Batch 5 targeted backend integration verification passed; Batch 6 release hardening and cleanup source delivered; Resident Import targeted tests and owner-reported manual import/reset/feedback verification passed; full regression passed (123 tests, 20,092 assertions, no failures or errors). Implementation and automated regression are complete; residual manual/deployment and fault-injection checks are explicitly retained below. This checklist records planned behavior, not existing functionality. Mark an implementation item complete only when its stated scope is verified; record commit hashes and test evidence separately.

## 0. Scope and preparation

- [x] Owner approved a dynamic XLSX template and dedicated import page, with a maximum of 500 residents and 5 MB per file.
- [x] Owner approved insert-only import, complete pre-validation, preview, explicit confirmation, revalidation, atomic transaction and concurrency protection.
- [x] Owner approved the exact download button label "Download Template", preserving existing index search and GridView.
- [x] Owner approved excluding marital_status and life_status, using existing ActiveRecord lifecycle instead of batchInsert, and using resident.create rather than a new permission.
- [x] Owner instructed reuse of import conventions in backend/modules/content and preference for existing libraries.
- [x] Remote dev branch existence verified; root AGENTS.md, README.md, .agents/se_principle.md, tests/AGENTS.md, Resident model/base model, BaseActiveRecord, ActiveReferenceGuard, controller, index view and code helpers inspected for initial design.
- [ ] Verify local dev branch, working tree, remote HEAD and distinct development/test DB targets before implementation.
- [ ] Review applicable nested AGENTS.md, relevant domain documentation, testing principles, tests/README.md, existing tests and fixtures.
- [ ] Inventory backend/modules/content import implementation (actions, forms, components, views, temporary storage, validation, error reporting, permissions, tests); reuse compatible conventions and components without changing content behavior.
- [x] Inspect composer.lock and installed dependencies for XLSX support; owner installed and verified PhpSpreadsheet 5.12.0; remote manifest and lock now include it.
- [ ] Inspect Resident migrations and actual unique index on identity_number (including soft-deleted records), nullable NIK semantics, AuditBehavior, UUID and status defaults, existing database locking/transaction contracts.
- [ ] Establish targeted baseline tests and finalize minimal file inventory. Obtain owner approval if findings materially change the approved scope.

### Batch 1 — static preparation (2026-12-06)

- [x] Verify remote dev HEAD at inspection: `1e4230125d8055a97b2a74a47d082acad158ebc0`; recursive tree returned without truncation.
- [x] Inspect all 17 source files under `backend/modules/content`: Article, Category and Page controllers expose CRUD only; article/page forms use existing file-storage upload widgets for attachments/images. No spreadsheet import, preview, batch token or atomic import workflow found on dev. Repository tree also has no other import-named implementation besides this checklist. Do not read another branch to resolve this discrepancy.
- [x] Inspect composer.json and composer.lock: no identified spreadsheet/XLSX library among locked production/development packages. Installed vendor/platform state remains unverified. PhpSpreadsheet is a candidate, not an installed dependency.
- [x] Inspect resident schema migration `m261201_100200_create_resident_table.php`: nullable CHAR(16) identity_number; unique index `ux_resident_identity_number` covers all rows, including soft-deleted records; unique UUID and restrictive reference FKs. Physical schema and InnoDB remain unverified.
- [x] Inspect AuditBehavior and UuidBehavior: before insert assigns UTC created_at and current actor, generates UUID; update audit is only assigned on a dirty update. BaseActiveRecord initializes verlock to zero; model defaults life_status to Alive and marital_status to null. Preserve these contracts.
- [x] Read tests/README.md and .agents/testing_principles.md; identify ResidentIntegrityTest, ResidentMassAssignmentTest, ResidentOptimisticLockCept and existing Family/ReferenceConcurrencyTest as relevant baseline or concurrency patterns. Fixture/test source review is partial; no tests executed.
- [x] Owner resolved missing content import reference: inspect backend/controllers/UserProfileController.php for upload conventions and use PhpSpreadsheet for XLSX.
- [x] Confirm local platform and installed dependencies; owner generated Composer manifest/lock and pushed them to dev; no manually fabricated lockfile.

Batch boundary: no feature code written. GitHub connection permits source inspection and remote documentation edits but does not provide the owner's local checkout, installed vendor, or MySQL test target. Local branch/working tree, physical indexes, baseline tests and platform checks remain open. Original compound checklist entries stay unchecked until all conditions are satisfied. Prefer grouped implementation batches once these blockers are resolved.

### Batch 2 — upload reference and dependency preparation (2026-12-06)

- [x] Owner approved `phpoffice/phpspreadsheet`; owner will execute targeted local tests, with full regression deferred to final closeout. Provide all related verification commands together in one shell block, separate from the synchronization command.
- [x] Inspect `backend/controllers/UserProfileController.php`, `backend/views/user-profile/index.php` and `common/config/base.php`: existing avatar upload uses file-kit UploadAction/DeleteAction, CSRF enabled, verb filtering, size/type validation, user-scoped session key and server-side ownership/path checks. Default fileStorage writes to `@storage/web/source` and exposes a base URL. Reuse applicable security conventions, not the public avatar storage or image-specific action. Resident XLSX upload should use a Yii UploadedFile/form validator and private runtime batch storage, with no public download URL for uploaded data.
- [x] Owner installed PhpSpreadsheet 5.12.0 locally on dev using `composer require phpoffice/phpspreadsheet` (constraint ^5.12). Seven packages added, zero updated or removed; composer validate, platform checks (PHP 8.4.28) and XLSX round-trip preserving leading-zero 16-digit identifier passed in supplied log.
- [x] Owner approved exact private storage directory `backend/runtime/resident-import/` (Yii alias `@backend/runtime/resident-import`); keep outside web root, restrict permissions and apply batch cleanup.
- [x] Owner pushed dependency files; remote dev at 8bcfad814e0fce05dc89c7fe282e7b10a2a89c58 contains manifest ^5.12 and locked PhpSpreadsheet 5.12.0.
- [x] Inspect updated remote dev dependency snapshot at 8bcfad814e0fce05dc89c7fe282e7b10a2a89c58 before template implementation.

Dependency gate resolved. Owner also removed npm-asset/font-awesome; fortawesome/font-awesome 5.15.4 remains locked. Subsequent composer update reports one install, 45 updates and no security vulnerability advisories; remote lock confirms symfony/http-foundation 7.4.25, symfony/yaml 8.2.0, jquery 4.1.0 and select2 4.2.0. Existing abandoned packages and PSR-4 warnings remain; broad dependency changes are owner-maintained and outside import implementation. Local database baseline remains owner-side; verify browser compatibility of changed assets during relevant UI review.

## 1. Dynamic XLSX template

- [x] Generate XLSX on demand from the application; do not commit static generated workbooks.
- [x] Use Residents (data entry), Instructions (format, required fields, examples, limits) and References sheets; workbook structure verified by owner test. Live reference freshness remains pending.
- [x] Define an explicit import allowlist aligned with canonical Resident safe attributes; share the column definition between template and parser.
- [x] Preserve stable headers and document the expected sheet/header layout; reject unknown or disallowed data columns.
- [x] Format NIK, passport and stay permit identifiers as text; protect 16-digit NIK against Excel numeric precision loss; document YYYY-MM-DD birth dates. Template round-trip passed; reader date rejection tested separately in Batch 3.
- [ ] Provide dropdowns where practical for sex, blood type and active database references; derive code/label lists from existing helpers and reference models, not duplicated hardcoded business rules.
- [x] Provide clear reference ID/label instructions and unambiguous mapping; validate server-side against current active references regardless of Excel dropdowns.
- [ ] Verify template round-trip, blank data area, headers, text formats, instructions and reference freshness.

### Batch 2 source delivery (2026-12-06)

- [x] Source commit `73edc6832b3411ac86f119e356ccaaa8b3dc20b0`: add ResidentImportTemplate and focused backend unit test, GET download-template action guarded by resident.create, and Download Template link in resident index; search/GridView unchanged. Reference dropdowns use named ranges and code - label strings; direct integer codes also accepted by intended parser. All data-entry cells are text-formatted, with blank rows and stable headers. No importer, upload or persistence changes yet.
- [x] Owner reported PHP lint passed for all four Batch 2 PHP files.
- [x] Owner reran backend unit configuration lint and ResidentImportTemplateTest: PASS (1 test, 24 assertions, 0.386s, 44 MB) after bootstrap correction.
- [ ] Verify actual XLSX download in browser, dropdown behavior, live reference options and authorization. Header rejection belongs to parser batch.
- [ ] Verify actual reference freshness with current database and access denial for unauthorized users. Automated route/access coverage remains pending.

### Approved import columns

The current workbook has 17 headers: display-only `No` in A, followed by the 16 attributes below in B–Q. `No` is prefilled 1–500, ignored by persistence, and number-only rows are skipped. The old 16-column template is no longer accepted.

| Attribute | Format / rule | Required |
| --- | --- | --- |
| identity_number | Text; exactly 16 digits when present; unique including soft-deleted residents | No |
| resident_name | Text; max 200 characters | Yes |
| sex_code | Existing helper codes (1 male, 2 female) | No |
| birth_place | Text; max 100 characters | No |
| birth_date | YYYY-MM-DD; valid calendar date, not in future | No |
| blood_type | Existing BloodTypeHelper code | No |
| religion_id | Active religion reference ID | No |
| education_id | Active education reference ID | No |
| occupation_id | Active occupation reference ID | No |
| income_id | Active income reference ID | No |
| nationality_id | Active nationality reference ID | No |
| passport_number | Text; max 50 characters | No |
| stay_permit_number | Text; max 50 characters | No |
| father_name | Text; max 150 characters | No |
| mother_name | Text; max 150 characters | No |
| notes | Text; respect schema/model constraints | No |

Do not accept id, uuid, verlock, created_at, created_by, updated_at, updated_by, is_deleted, deleted_at, deleted_by, marital_status or life_status from the workbook. Use existing persistence behaviors/defaults: timestamps at actual save time, current actor, generated UUID, verlock = 0, existing deletion defaults, existing marital status rules and life_status default Alive. Do not bypass derived-status rules or introduce historical event imports.

## 2. Upload and pre-validation

- [ ] Follow existing content import conventions for upload and workflow where compatible; use a dedicated form model as needed.
- [ ] Accept only genuine XLSX; check file extension/type, structure, size (5 MB), empty/corrupt/encrypted files and required sheets/headers.
- [ ] Bound decompressed workbook size, sheet/row/column processing and memory usage; do not trust compressed file size or workbook metadata alone. Reject formulas in imported cells without evaluating them.
- [x] Accept 1–500 nonblank resident rows; reject 501 or more rather than truncating. Ignore completely blank rows but retain original worksheet row numbers.
- [x] Reject numeric NIK cells that cannot reliably preserve all 16 digits; do not silently round, reconstruct or coerce identifiers.
- [x] Validate all rows and collect all actionable errors before any resident write; reuse canonical Resident validators and explicit allowlist, including active references.
- [x] Detect duplicate nonblank NIK within the file and against active and soft-deleted database rows. Report related row numbers for internal duplicates.
- [x] Keep NIK optional as in the existing model; warn that re-uploading a new batch with blank NIK may create duplicates. Do not deduplicate by name or upsert.
- [ ] Report data number, actual Excel row, attribute/column and actionable message; distinguish structural, validation and persistence/conflict errors. Summarize valid/invalid rows separately from error count.
- [x] Show a read-only preview and summary only allowing confirmation if every row passes; no resident writes during validation.
- [x] Verify valid/invalid/boundary files, multiple errors in one row, blank-row numbering, exact NIK preservation and no database changes.

### Batch 3 — reader and pre-validation source delivery (2026-12-06)

- [x] Source commit `cc6b072c23051237d78cf0dc04daa0e0969f5aa0`: add ResidentImportReader, ResidentImportForm and focused backend unit tests. Reader uses template column allowlist, XLSX-only reader, ZIP metadata limits (5 MB compressed, 20 MB expanded, 256 entries), required sheet names, worksheet bounds (2,000 physical rows and 16 columns), header validation, raw cells without formula evaluation, maximum 500 nonblank rows, original Excel row numbers, canonical Resident validation and internal NIK duplicate reporting. Form checks extension, MIME and upload size. No resident writes or HTTP upload routes.
- [x] Source correction `ef86d52907662bb14a89060be69379af0cb18ad6`: bound row iteration and provide field-specific actionable errors without echoing sensitive cell values.
- [x] Test coverage addition `d7e812e733293bb1115ec04c5f08e267e06a14a8`: synthetic soft-deleted NIK and inactive reference rejection, unchanged resident count during validation.
- [x] Owner reported all three PHP lint checks passed and ResidentImportReaderTest PASS (5 tests, 40 assertions, 2.753s, 60 MB). Tests cover blank rows, valid codes, multiple errors, both duplicate rows, numeric NIK, invalid date, formula, forbidden header, empty/corrupt workbook, 500/501 rows and deleted database NIK/inactive reference. Upload transport validation, malformed archive/resource-limit adversarial tests and HTTP preview remain open; do not claim complete security or runtime verification.
- [ ] Confirm workbook dimension and ZIP bounds on representative files. Code-label parsing treats integer ID as authoritative; labels are display hints and current IDs are checked by canonical validators. Physical row limit 2,000 permits blank gaps but rejects sparse oversized sheets. Further hardening may be required for malformed XLSX before exposing upload route.

## 3. Validated batch lifecycle and security

- [ ] Follow content module temporary-file/token conventions where they satisfy requirements; proposed fallback: private runtime storage, no new table.
- [x] Bind a cryptographically random batch token to the authenticated operator and validated file/payload, verify SHA-256 integrity, and enforce 30-minute expiry.
- [x] Keep files outside public web paths with restricted permissions; never trust client-submitted preview attributes or file paths.
- [ ] Prevent concurrent/repeated execution of the same batch with atomic claim/locking and single-use confirmation; address commit/response failure and replay behavior, including rows without NIK.
- [x] Remove temporary data on successful import, cancellation and expiry; implement bounded cleanup and define failed-import behavior.
- [ ] Enforce resident.create on all import/download/validation/confirmation routes, plus POST and CSRF for upload/confirmation/cancellation mutations; reject unauthorized direct requests.
- [ ] Escape report/preview content, avoid logging full NIK or other resident personal data, and do not expose raw SQL/exception details.
- [ ] Verify ownership, tampering, expiration, repeat/concurrent confirmation, unauthorized access, HTTP methods and CSRF.

## 4. Atomic persistence and concurrency

- [x] Re-read the exact validated batch and revalidate all rows against current state at confirmation; reject changes or conflicts before writing where detectable.
- [x] Use a single outer transaction on Resident::getDb() for all rows; save new Resident instances through saveSafely()/existing ActiveRecord lifecycle, never batchInsert or direct SQL bypass.
- [x] Preserve AuditBehavior, UuidBehavior, BaseActiveRecord insert verlock initialization and ActiveReferenceGuard; do not modify stable shared behavior without demonstrated need and approval.
- [ ] Verify nested transactions/savepoints and rollback semantics on false saves, validation failures, unique/FK violations, deadlocks and exceptions; discard rolled-back model instances and do not report success before commit.
- [x] Map row-specific persistence failures to original data/Excel row and field where known; report batch-level conflicts clearly when a precise row cannot be established.
- [x] Enforce NIK uniqueness with the database constraint, not only pre-validation; ensure competing CRUD/import operations cannot create duplicate NIK.
- [x] Reuse active-reference locking so references cannot become invalid during dependent writes; test concurrent reference deactivation.
- [ ] Permit independent operators to import distinct data concurrently; do not take a global import/table lock. Handle deadlocks/lock timeouts by rolling back the entire batch and reporting a safe retry path; no silent partial commit.
- [ ] Verify 1 and 500 successful inserts, failure near the end of a batch with zero committed rows, timestamps at save time, actor, UUID, verlock = 0 and derived status defaults.
- [ ] Exercise real concurrency using separate database connections/processes: overlapping NIK, distinct batches, concurrent CRUD insert, reference deactivation and duplicate confirmation. Assert resulting database state.

### Batch 4 — atomic persistence and private batches (2026-12-06)

- [x] Source commit `700f31a4010f010c43de32910e889c092e7f872f`: ResidentImportBatch copies uploads to private runtime token directories (0700, files 0600), validates exact copy, stores owner/expiry/SHA-256 metadata, takes per-token nonblocking exclusive flock, consumes readiness marker before persistence, cleans on confirmation/cancel and opportunistically after expiry. Invalid preview creates no usable token. ResidentImportPersistence revalidates file, requires its own outer transaction, uses Resident::saveSafely and rolls back on false save/exception. No global table lock or batchInsert.
- [x] Source corrections `a2f2554e3cc4ea7967df0242d5dd783c5e6109fc` and `26e6acdda001c760caacf5dac98375fc41ec009b`: handle transaction/commit uncertainty and disable SQL logging/profiling during persistence; skip fresh entries when bounding expired cleanup work.
- [x] Tests added in `05173dd1f9df1b789a5aa1ceec5eb36e6f63c53e`: private permissions, wrong owner, invalid token, lock contention, single-use including blank NIK, tampering, expiry, cancellation, 500-row audit and independent connection visibility, conflicting NIK on second row rollback, distinct batch progress, concurrent reference removal and stale preview rejection. Uses separate MySQL connections with test DSN/engine checks and synthetic-prefix cleanup; no global schema changes.
- [x] Owner reported all three Batch 4 PHP lint checks passed.
- [x] Owner reported common unit ResidentImportBatchTest PASS: 4 tests, 5630 assertions, 6.773s total, 60 MB, lint PASS. Verified private storage, replay, 500-row audit, duplicate rollback, distinct batch progress and reference removal/revalidation. Backend unit transaction: true remains unchanged.
- [ ] Further coverage before release: crash/orphan cleanup, late failure near row 500, true overlapping import confirmations in separate processes, malformed archives and upload form validation, actual deadlock and commit-uncertainty fault injection. Per-token flock requires common filesystem with reliable flock semantics; multi-host independent runtime storage is unsupported. Expiry prevents use immediately; physical cleanup is opportunistic on prepare/explicit cleanup, and a scheduled cleanup entry point is still needed for idle deployments. Consumed batches are not retried; reupload after checking outcome if commit is uncertain. HTTP owner binding/RBAC/CSRF, sanitized request handling and preview SQL logging protection remain Batch 5 work. No controller routes enabled here.

## 5. Backend integration

- [x] Add "Download Template" and "Import Residents" alongside existing Add New Resident in backend/views/resident/index.php, gated by resident.create.
- [x] Keep index simple; do not change existing search, visibility filters, GridView or CRUD behavior.
- [x] Add dedicated import page (not modal) with upload, instructions, validation report, preview, confirmation and navigation back to index.
- [x] Keep controller focused on request orchestration and views on presentation; place substantial parsing/transaction logic in an appropriate Resident-specific component/form following existing content module conventions.
- [x] Use existing Yii translation conventions, UI styling and safe rendering.
- [x] No new RBAC permission/migration, no planned schema migration, generic import framework, queue or permanent import-history table.
- [ ] Verify existing content import and Resident CRUD/search regressions.

### Batch 5 — backend integration delivery (2026-12-06)

- [x] Source `658c4aa8184aff4a01c95fddcc45457421fddf28`: add dedicated import page, index link, GET import/download and POST validate/confirm/cancel routes. Bind owner to current authenticated user, enforce resident.create in controller and global access rule, use default Yii CSRF protection, validate token shape, render encoded read-only preview/errors, show conflict/unknown-outcome warnings, no-store/private response, no-referrer, no new permissions. Reader disables SQL logging/profiling during validation and restores previous flags.
- [x] Source `9d9ad04d34069dd2aedab01eb755d58e8c0dbfac`: targeted functional coverage for authorized/unauthorized page access, button visibility, missing upload, invalid/unavailable token, HTTP method enforcement and no resident writes. Functional test configuration disables CSRF and uses automatic transactions; actual upload/commit/CSRF must be checked in manual browser flow, with component persistence already tested in common suite.
- [x] Owner reported Batch 5 PHP lint PASS, reader regression PASS (5 tests, 40 assertions), and ResidentImportAccessCept PASS after access cache correction (1 test, 28 assertions, 1.019s, 26 MB); temporary project permission setup/teardown completed.
- [ ] Manual browser checks: template download, upload valid/invalid XLSX, preview, cancel, confirm, duplicate submission, CSRF, user access, existing index/search. Validate actual uploaded files and resource bounds before release. No full regression yet.

## 6. Verification and closeout

- [ ] Run PHP lint and targeted common/backend tests after each logical implementation stage.
- [x] Run full affected common unit and backend functional suites (PHP CLI output_buffering=65536 for functional tests), plus relevant frontend regression according to tests/README.md.
- [ ] Verify dedicated TEST_DB_* target before database-backed tests; use synthetic data and do not reset production/development databases.
- [x] Measure 500-row validation/import runtime and memory use; verify limits are practical and synchronous workflow remains suitable.
- [ ] Perform manual browser review: download, fill, upload, error correction, preview, confirmation, success, cancellation and existing index.
- [ ] Update relevant user/developer documentation to describe verified behavior only.
- [ ] Review focused diffs, commit each verified logical change with English messages, push approved scope only to dev using fast-forward updates, verify remote HEAD.
- [ ] Record commit hashes, exact test commands/results, limitations and owner-side verification evidence; provide git pull --ff-only origin dev separately from grouped test commands.

### Batch 6 — release review and cleanup (2026-12-06)

- [x] Review component, archive, storage, controller access and test isolation source against approved scope. Retain canonical validation and transaction protections, backend unit transaction: true and existing common concurrency suite. No new schema/dependencies/permissions.
- [x] Source `2bfcb245d202537d1d627f54f4e4dd925038f28e`: ZIP consistency check, duplicate/unsafe part name rejection, actual streamed decompression length checks, fail closed on private file permission failure, cleanup count and console resident-import/cleanup command.
- [x] Source `abc861962be38683e4ee7d7b95d08b6e95dc2647`: archive and dimension tests, isolated filesystem cleanup test, docs/resident_import.md. Manual 30-row XLSX supplied in conversation (not committed), two intentional errors: B8 missing name, E24 impossible date. Expected 28 valid/2 invalid, no insert, assuming unused synthetic NIKs.
- [ ] Owner runs lint and final regression with dedicated TEST_DB_* configuration, verifies cleanup command under the application OS account and schedules it in deployment. Verify workbook in browser, correct two cells, cancel and confirm, inspect CSRF and audit records. Record actual runtime and memory.
- [ ] Remaining limitations to acknowledge at final sign-off: actual deadlock/commit-uncertainty fault injection, separate PHP process contention and failure near row 500 not yet exercised; existing controlled two-session tests passed. Archive hardening is defense in depth, not a complete proof against every malformed workbook. Multi-host independent runtime unsupported. Scheduled cleanup requires deployment configuration. No claim of completed full regression or production readiness until owner evidence.

### Final verification gate

- [x] Owner verified numbered workbook template, reader and atomic batch tests; manual import succeeded.
- [x] Owner verified consolidated dummy reset controller: both PHP lint checks, both console help commands, console unit 3 tests/14 assertions (0.097s, 18 MB).
- [x] Owner reran ResidentImportPreviewTest after isolated asset manager correction (05c6ec3e): PASS 1 test, 15 assertions, 0.060s, 16 MB.
- [x] Owner ran full Codeception regression with acceptance server available: 123 tests, 20,071 assertions, 121 passed, two frontend acceptance failures, 68.174s, 160.65 MB. All import, backend, common, console, frontend functional and API functional tests passed.
- [x] Owner confirmed actual dummy reset and reseed succeeded. Exact before/after snapshots of imported/soft-deleted rows and preserved reference/user/RBAC tables were not supplied.
- [x] Owner confirmed progress bar and success notification appear, Confirm Import succeeds, and preview contains ten rows.
- [ ] Separate manual cancellation, real CSRF rejection, live reference freshness and exact success-count assertions were not explicitly reported.
- [ ] Record final owner results and accept or resolve remaining concurrency/fault-injection limitations before closeout. No additional feature expansion planned.

### Batch 6 — Frontend Acceptance Regression Correction and closeout

- [x] Source `d832217dfb756747ff946fb94127dc53346344ff`: align frontend HomeCept with the public demographic dashboard and SignupCest with persisted active user, authenticated navigation and session continuity; preserve invalid-input scenarios. No production code or suite configuration changes.
- [x] Owner reported PHP lint PASS on both modified files.
- [x] Owner ran frontend acceptance: 3 tests, 39 assertions, 1.707s, 22 MB, all passed.
- [x] Owner ran full regression: 123 tests, 20,092 assertions, 65.359s, 160.65 MB, all passed. Common unit 68; console unit 3; backend acceptance 1, functional 25, unit 9; frontend acceptance 3, functional 10; API functional 4.
- [x] Owner previously confirmed manual reset/reseed, progress bar, success notification, Confirm Import and ten-row preview.
- [x] Record final regression evidence and close the implementation batch. No further feature changes planned.
- [ ] Residual verification/deployment: manual cancellation, real import CSRF rejection, live reference dropdown freshness, exact success-count check and preserved-table snapshots during reset were not explicitly reported. Schedule cleanup under application OS account. Actual deadlock/uncertain-commit fault injection, failure near row 500 and overlapping confirmations in separate PHP processes remain untested. Do not interpret full regression PASS as proof of these scenarios or unconditional production readiness.

## Progress log

- 2026-12-06 — Post-closeout maintenance: commit `7d06477e657ae3d6ee4f2fdc76ceafbb18e4ee1a` corrects the Resident NIK regex for PHP and JavaScript compatibility and standardizes Indonesian Update terminology to Ubah. Owner reported six PHP lint checks passed, ResidentIntegrityTest 3/110, DemographicTranslationTest 2/1051, ResidentImportReaderTest 6/70 and ResidentOptimisticLockCept 1/45 all passed (12 tests, 1276 assertions). Browser submission verification and a fresh full regression after this maintenance change have not been reported. Earlier full regression baseline remains 123/20092 for its tested revision. No further application changes in this documentation update.

- 2026-12-06 — Final owner-local verification of frontend acceptance corrections `d832217dfb756747ff946fb94127dc53346344ff`: two lint checks passed, frontend acceptance 3/39 passed, full regression 123/20092 passed (65.359s, 160.65 MB), zero failures/errors. Both previous frontend acceptance failures resolved. Implementation and automated regression complete; remaining explicitly unverified checks retained. Documentation-only closeout; no additional application changes or database writes.

- 2026-12-06 — Owner confirmed actual reset/reseed, progress bar and success notification, successful confirmation and ten-row preview. PreviewTest PASS 1/15. Full regression 123 tests, 20,071 assertions, two failures, no errors; all import-related suites pass. Outstanding frontend acceptance HomeCept expects removed About navigation; SignupCest expects tester username link after registration, while corresponding functional signup verifies persisted user successfully. Exact cause of missing signup link requires inspection of failure HTML and current frontend authentication/navigation contract. No frontend source or test changes made. Import feature verification is substantially complete; global regression remains open, and previously documented fault-injection/manual coverage limitations remain.

- 2026-12-06 — Owner reported consolidated ProjectDummyMigrateController lint PASS (2 files), help resolves in development and test console, 3 tests/14 assertions PASS (0.097s, 18 MB), including noninteractive rejection. Recorded final verification gate and reconciled checklist against earlier reported evidence. Actual reset/reseed, latest preview test, browser feedback and full regression still pending. No source changes or database writes in this update.

- 2026-12-06 — Owner approved consolidation of reset into ProjectDummyMigrateController. Commit `aa753451693e02d724672a80bda1175aa1567b75` replaces `demographic-data/reset` with `project-dummy-migrate/reset`, deletes the separate controller without alias, preserves native migration actions, retains all reset safeguards and rejects alternate DB/history configuration. README and console/dummy docs now use the single reset route. Console unit coverage added for action placement and noninteractive rejection; local runtime and disposable database reset/reseed verification pending. No database deletion performed.

- 2026-12-06 — Owner approved a single destructive development reset command for manual import retesting. Commit `87f425b1856be47749995809f7c119b900c03cb7` adds `demographic-data/reset`, restricted to interactive development/test, verifies configured MySQL database and InnoDB tables, displays counts and requires exact database-name confirmation. Transactional DELETE clears six transaction tables including manually imported and soft-deleted rows, and removes dummy history entries except base marker; no schema or other migration history changes. README, dummy README and console documentation updated. Local command bootstrap and disposable-database reset/reseed verification pending; no database deletion executed remotely. Stop application writes before reset and discard any previously validated import previews.

- 2026-12-06 — Owner reported progress change lint PASS, translation 2/1048 PASS, access functional 1/28 PASS; preview unit failed during JS asset registration because the common unit application lacks an asset publication directory. Correction `05c6ec3e00cea103ebed7d6bb872990f2d44c311` uses an isolated temporary asset manager and restores original request/controller/view asset state; targeted rerun pending. Dummy migration documentation clarifies seed-owned rollback versus manually imported rows, soft-delete NIK reservation and disposable database rebuild. No arbitrary hard-delete command or production config change. Browser progress/alert verification remains open.

- 2026-12-06 — Owner verified numbered workbook changes: six lint checks passed, template 1/27, reader 6/70, preview 1/11, common batch 4/5630 all passed. Owner manually confirmed successful import but reported missing progress and success count. Layout inspection found only the `alert` flash key is rendered; import previously set success/warning keys. Commit `459ad15f386ed69574475140e524e2833f5a73a0` uses existing alert payload, adds page-scoped indeterminate progress overlay for validation and confirmed import, blocks interaction and repeated submission, resets on pageshow, preserves native POST/CSRF and atomic transaction. No server percentage or queue added. Preview markup assertions and documentation updated; browser animation, locking, success/cancel alerts and final regression remain pending.

- 2026-12-06 — Owner reported four lint checks PASS, DemographicTranslationTest 2/1044 PASS, ResidentImportAccessCept 1/28 PASS; preview unit rendering failed before assertions because the test request lacks cookieValidationKey. Owner clarified No must also be in XLSX. Commit `9b2ccb8ee2dad4eae8a0b428c621fa2c722d1b84` introduces 17 workbook headers (No plus 16 canonical attributes), prefills No 1–500, shifts text styles/dropdowns/parser and test fixtures one column right, ignores No entirely and recomputes data sequence from nonblank resident attributes. Number-only rows are skipped; old 16-column files are rejected by exact header validation. Preview test supplies a temporary test-only cookie key and restores it; CSRF remains enabled. Targeted template/reader/batch/preview reruns pending. Previous sample workbook requires new No column; missing-name cell now C8, invalid date F24. No database schema or production security configuration changes.

- 2026-12-06 — Owner Batch 6 report: five lint checks passed; reader 6 tests/68 assertions, cleanup 1/12, batch 4/5630 all passed; cleanup command help resolved. Full run 120 tests/18984 assertions, four acceptance connection errors (localhost:8080 unavailable), one Indonesian catalogue failure in DemographicTranslationTest. All backend functional and API/frontend functional tests passed. Owner requested compact responsive preview, first ten rows only, No column display only, confirmation above data. Source `0d198375cc0e2a271b61b9374872b629284af338` limits preview to No/NIK/name/sex/birth date with fixed width wrapping; full validation and persistence unchanged. Translation correction `6588717274cc9102319e98364a1144f6c03e1c10` adds missing import catalogue entries. Preview rendering test `f3b8128d21dfb7bbd8d1a69f3a2e0bb09bd59b2b` checks row limit, headers, action placement and display-only numbering. Targeted rerun and manual responsive verification pending; full regression not yet green. No change to XLSX schema or database.

- 2026-12-06 — Batch 6 source review, archive hardening, cleanup command/tests and operational documentation delivered. Sample workbook generated outside repository. Final local regression and manual verification pending.

- 2026-12-06 — Owner reran corrected ResidentImportAccessCept: PHP lint PASS, functional PASS (1 test, 28 assertions, 1.019s, 26 MB); temporary project permissions created and removed as reported. Batch 5 targeted automated verification passed. Manual browser, real CSRF/upload/commit flow, release hardening and final regression remain open. No application or test source changes in this update.

- 2026-12-06 — Batch 5 owner verification: all six PHP lint checks PASS; ResidentImportReaderTest PASS (5 tests, 40 assertions, 2.352s, 60 MB). ResidentImportAccessCept failed after 19 assertions: import buttons still visible after permission removal. Locked Yii User::can caches permission decisions per identity; Codeception reuses the user component across requests (only view is recreated). Correction `746d2c9154bad22140babafb0c3884aabf23e677` resets the identity access cache after permission changes and explicitly verifies uncached create denial/index allowance before HTTP assertions. No application RBAC or suite changes. Targeted functional rerun pending.

- 2026-12-06 — Owner verified Batch 4 (4 tests, 5630 assertions, 6.773s, 60 MB; lint PASS). Batch 5 controller/view/global access integration and functional test pushed; runtime pending. Remaining release hardening, scheduled cleanup and manual verification remain open.

- 2026-12-06 — Batch 4 test isolation correction `56f45e8961b829b8bbce6bf8a3a8eb5ca8cbd2b1`: move database-backed ResidentImportBatchTest from backend unit to existing common unit suite alongside concurrency integration tests; no suite configuration changes. Add a committed test-owned active identity using schema-required values, remove it by exact ID after resident fixture cleanup, and verify visibility from independent connection. Concurrent reference removal now requires a valid reported row/Excel row pair, zero committed rows on both connections, and transaction recovery rather than assuming a particular first blocked row; locking reads on dependent indexes may block the first insert (exact local lock trace not established). Duplicate conflict test still requires rollback at row 2. Stale reference revalidation still asserts exact attribute and row. Owner-local lint and targeted tests pending. No application changes.

- 2026-12-06 — Owner rerun: independent connection setup now succeeds; private storage/replay and concurrent duplicate/rollback scenarios passed. Maximum batch audit failed because no persisted active test user exists; concurrent reference removal failed on row-number assertion (expected 2, actual 1), cause not yet established. Reader 5 tests/40 assertions and template 1 test/24 assertions passed. Owner explicitly requested restoring default backend unit transaction: true to protect unrelated tests; retain production concurrency protections. Batch-specific transaction override documented; maximum batch fixture and reference contention test remain unresolved. No full Batch 4 pass claimed.

- 2026-12-06 — Batch 4 second owner rerun: lint PASS; four setup failures at PDO object independence assertion, no import scenarios executed. Inspected locked codeception/module-yii2 1.1.12 source (TransactionForcer): automatic transaction mode reuses PDO objects for identical connection configuration. Corrected backend unit suite with transaction: false, matching common unit suite; added explicit no-transaction assertions and documented manual test isolation in tests/README.md. Commit `4fddee06ef93090f85c7819f5e230254776c1247`. Runtime verification still pending; all three affected backend unit classes should be rerun because their suite configuration changed.

- 2026-12-06 — Batch 4 owner verification: three PHP lint checks passed; four tests failed in setup at the CONNECTION_ID independence assertion (line 48), before import scenarios ran. Correction `f122ce381d90d7d6c81bb7d420773bc28cc9aa5f` disables persistent PDO and Yii query caching on both test connections, reads session IDs directly from PDO, retains distinct-session and database/engine safety checks, and guards fixture cleanup until setup is verified. Exact cause of matching session IDs not runtime-confirmed. Targeted rerun pending; no import runtime success claimed.

- 2026-12-06 — Owner verified Batch 3: 3 lint checks and 5 tests / 40 assertions pass (2.753s, 60 MB). Batch 4 private batch and atomic persistence source/tests delivered; runtime verification pending. No UI, schema, RBAC or dependency changes.

- 2026-12-06 — Owner verified template unit test: 1 test / 24 assertions, 0.386s, 44 MB, configuration lint passed. Batch 2 automated verification accepted; browser/access checks remain pending. Batch 3 reader/form and focused tests pushed; runtime not executed here. No persistence, temporary batch or import UI implemented in this batch.

- 2026-12-06 — Batch 2 owner verification: all four PHP lint checks passed. ResidentImportTemplateTest failed during suite bootstrap, before any assertion (missing tests/config/unit.php). Source correction `04916bc598b9da7d3cebecb232d7cad5ade97382` reuses existing tests/config/common/unit.php from backend unit configuration, preserving TEST_DB_* and session-free user configuration. No test assertions or application code changed. Targeted rerun pending; do not treat bootstrap correction as a passing workbook test.

- 2026-12-06 — Batch 2 dependency gate resolved on remote dev; template source commit 73edc6832b3411ac86f119e356ccaaa8b3dc20b0 pushed. Owner-local lint, workbook round-trip test and browser verification pending. No full regression run.

- 2026-12-06 — Owner supplied successful local PhpSpreadsheet 5.12.0 installation/platform/round-trip log and approved private runtime path. Remote manifest still unchanged. Root AGENTS.md updated with batch workflow, owner-local runtime verification, grouped targeted commands and final-only full regression (`99be0305e83d6940b7fd953edbc5e9f6b3a65afd`). Dependency synchronization remains pending.

- 2026-12-06 — Batch 2 preparation: owner approved PhpSpreadsheet and targeted owner-side verification; UserProfileController upload conventions inspected. Public avatar storage is unsuitable for resident PII; private Yii upload workflow retained. Composer resolution and template implementation pending dependency gate.

- 2026-12-06 — Batch 1 static preparation: full content module scan, locked dependency inventory, Resident schema/audit review and initial test inventory recorded above. Existing content import not found; no runtime verification. No feature changes.

- 2026-12-06: Functional requirements and design approved by owner. Initial static source review completed; content import implementation, dependency inventory, schema verification and runtime baseline still pending. No feature code, migrations or tests implemented or executed. This document is the implementation checklist.
