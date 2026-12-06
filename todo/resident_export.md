# TODO — Resident XLSX Export

Status: owner-approved functional scope, 2026-12-06. Batch 1–5 source delivered; owner-local targeted tests passed (7 tests, 154 assertions). Browser, local resource benchmark and full regression pending. Mark checklist items complete only after verification; record source commit hashes and owner-reported test evidence by batch.

## 0. Scope and preparation

- [x] Owner approved dedicated Resident export page, mandatory primary filter dropdown and value, optional additional filters, selectable columns, preview count, dynamic cell budget and server-side enforcement.
- [x] Remote dev branch exists; initial inspection of root AGENTS.md, README.md, .agents/se_principle.md, tests/AGENTS.md, Resident controller, search model, base model and index conventions completed.
- [x] composer.json on dev declares phpoffice/phpspreadsheet ^5.12; reuse the existing XLSX dependency and import-template response conventions.
- [ ] Verify local dev checkout, working tree, remote HEAD, installed dependencies and separate TEST_DB_* target. Review applicable nested AGENTS.md, relevant domain docs, tests/README.md, .agents/testing_principles.md, existing tests, RBAC migrations, query scopes, indexes and reference helpers before implementation.
- [ ] Establish relevant baseline tests; obtain owner approval if findings materially change scope.

## 1. Approved functional design

Provide an Export Residents button on the existing Resident index, gated by export permission. Open a dedicated form page; preserve index GridView, CRUD and import behavior.

### Primary filter (required)

One dropdown selects exactly one attribute: resident_name (Resident Name), birth_place (Birth Place), father_name (Father Name), mother_name (Mother Name). A separate required text input specifies a literal prefix (starts with). Reject missing, whitespace-only, malformed or unsupported fields/values. Trim and enforce schema-aligned lengths; escape LIKE metacharacters and use Yii parameter binding. No unrestricted export. Existing search semantics must remain unchanged outside export.

### Additional filters (optional)

Reuse existing ResidentSearch rules, helpers, reference options and query behavior where compatible: identity_number, sex_code, birth_date, blood_type, religion_id, education_id, occupation_id, income_id, marital_status (including unknown), life_status and nationality_id. Combine with the primary filter using AND. Use existing dropdowns/reference IDs, not new income categories. Validate all submitted filters server-side.

### Export columns

Use an explicit allowlist, checkboxes, Select All and at least one selected business column. Always include an automatic row number; it is not selectable. Default checked: resident_name, sex_code, birth_place, birth_date.

| Attribute | Default selected |
| --- | --- |
| resident_name | Yes |
| identity_number | No |
| sex_code | Yes |
| birth_place | Yes |
| birth_date | Yes |
| blood_type | No |
| religion_id | No |
| education_id | No |
| occupation_id | No |
| income_id | No |
| marital_status | No |
| life_status | No |
| nationality_id | No |
| father_name | No |
| mother_name | No |
| passport_number | No |
| stay_permit_number | No |
| notes | No |

Reject unknown or malformed selections; normalize or reject duplicates consistently so they cannot bypass budgeting. Exclude id, uuid, verlock, soft-delete and audit metadata. Filters and output columns are independent.

## 2. Resource budget and preview

Use existing Yii configuration conventions. Initial limits are conservative proposals accepted as the initial design, not benchmarked hosting guarantees:

| Parameter | Initial value |
| --- | ---: |
| residentExportMaxRows | 1000 |
| residentExportMaxCells | 10000 |
| residentExportBatchSize | 100 |

For N matching residents and K selected business columns:

- totalRows = N + 1 (header)
- totalColumns = K + 1 (row number)
- totalCells = totalRows * totalColumns
- maxResidents = min(maxRows, intdiv(maxCells, totalColumns) - 1)
- cellQuotaPercent = 100 * totalCells / maxCells

Reject invalid configuration, zero selected columns, zero matching residents and either exceeded limit. Never silently truncate a download. Enforce actual row/cell limits during final generation even if concurrent database changes occur after preview. Validate before expensive workbook creation. Prefer bounded limit-plus-one probing for rejection; if preview counting is bounded, label the result as a lower bound rather than an exact count. Inspect actual query cost and indexes; prefix matching is not a guarantee of index use.

| Residents | Selected columns | Total cells | Result |
| ---: | ---: | ---: | --- |
| 742 | 4 | 3715 | Allowed |
| 742 | 18 | 14117 | Rejected; max 525 residents |
| 500 | 18 | 9519 | Allowed |
| 1000 | 8 | 9009 | Allowed |
| 1000 | 18 | 19019 | Rejected |
| 1200 | 4 | 6005 | Rejected by row limit |

### UI and request flow

- [ ] Show primary dropdown, prefix input, additional filters, column checklist and Select All.
- [ ] Provide Check Record Count, Reset and Download Excel controls.
- [ ] Display matching count (or explicitly bounded lower bound), selected column count, total Excel columns, total cells, configured limits, dynamic resident limit, cell quota percentage and progress bar.
- [ ] Example: 742 residents, 4 selected columns, 5 total columns, 3715 cells, 37.15% quota, max 1000 residents.
- [ ] With all 18 columns, show 14117 cells, 141.17% quota, max 525 residents; explain that users must narrow filters or deselect columns. Cap visual bar width at 100%, retain actual percentage.
- [ ] Changing a filter invalidates the preview and disables download until a new count is requested. Changing only checklist selections recalculates locally without another database query; no automatic database request per keystroke.
- [ ] Preview and download perform server-side validation; download rechecks current matching data and actual dimensions independently of browser state. Do not trust a submitted preview count.
- [ ] Progress bar represents cell quota, not actual memory utilization.

## 3. Workbook and architecture

- [ ] Add backend/models/ResidentExportForm.php for input validation and export budget; reuse/adapt backend/models/search/ResidentSearch.php filtering without changing index behavior or duplicating business rules.
- [ ] Add backend/components/ResidentExport.php for XLSX generation, reference label mapping and resource handling; avoid generic export abstractions.
- [ ] Extend backend/controllers/ResidentController.php with lean authorized actions; add backend/views/resident/export.php and index button; add translations using existing conventions.
- [ ] Use stable ordering by resident_name then id; select necessary attributes and relation keys; eager-load required reference labels, avoid N+1 queries and use bounded batch reads where appropriate.
- [ ] Reuse PhpSpreadsheet Xlsx writer, php://temp, sendStreamAsFile and disconnectWorksheets pattern from actionDownloadTemplate; close resources on failure and avoid permanent/public storage.
- [ ] Produce localized bold headers, freeze header, AutoFilter, blank cells for nulls, reference labels instead of numeric IDs; filename residents-YYYYMMDD-HHMMSS.xlsx.
- [ ] Preserve NIK (including leading zeros and 16-digit precision), passport and stay permit as text. Write all untrusted textual values explicitly as strings to prevent formula injection.
- [ ] No new dependency, generic service hierarchy, queue/cron, Resident schema changes, generated model edits or optimistic-locking changes.
- [ ] Benchmark synthetic maximum-size exports, including long notes; batch reads do not bound PhpSpreadsheet workbook memory independently. Record measured peak memory and execution time and adjust limits only with evidence.

## 4. Authorization and privacy

Owner revision (2026-12-06): use existing `resident.create` for every export route and index button, as for import. No separate export permission is needed. The historical add-permission migration is retained because it was applied locally; a forward cleanup migration removes only that obsolete permission.

- [ ] Retire the previously introduced resident.export permission using a new project RBAC migration; preserve existing migration history and resident.create grants.
- [ ] GET resident/export, POST resident/preview-export, POST resident/download-export; explicit VerbFilter and resident.create checks on every action; preserve CSRF.
- [ ] Respect existing Resident access scope; exclude soft-deleted records. Deceased residents remain eligible unless filtered by life_status.
- [ ] Set Cache-Control: no-store, private on sensitive responses; keep filter values out of URLs, avoid personal data in error logs and public temporary files.
- [ ] Do not grant unrelated permissions or modify existing CRUD/import access.

## 5. Implementation batches and verification checklist

Follow root AGENTS.md, tests/AGENTS.md and existing Codeception suites. Each batch must be focused, reviewed and verified; do not claim unexecuted tests passed. Runtime tests are owner-local.

### Batch 1 — Form and budget validation

- [ ] Implement form, allowlists, configuration and dimension calculation.
- [ ] Test each primary option, blank/whitespace/invalid input, wildcard literals, malformed arrays, optional-only filters, no/unknown/duplicate columns, defaults and boundary arithmetic.
- [ ] Test row limits 999/1000/1001 with eligible column counts, cell budget exactly at and above limit (for example 999 residents and 9 selected columns = 10000 cells; 1000 with 9 = 10010), and invalid configuration.
- Proposed commit: feat: add resident export validation

### Batch 2 — Bounded query

- [ ] Implement shared-compatible filtering, AND combination, reference lookup and active-only visibility; preserve index search.
- [ ] Test all primary filters, optional reference/status filters, zero results, stable order, row/cell budget rejection, concurrent count changes and absence of silent truncation.
- Proposed commit: feat: add bounded resident export query

### Batch 3 — XLSX generation

- [ ] Implement workbook generation and stream/resource lifecycle.
- [ ] Round-trip XLSX tests: selected headers/order, dimensions, labels, nulls, NIK/leading zeros, formula-like text, zero/over-limit rejection and resource cleanup.
- Proposed commit: feat: generate resident XLSX export

### Batch 4 — Controller and RBAC

- [ ] Add actions and reuse resident.create, retire obsolete permission, with authorized/unauthorized/guest, method, CSRF and tampered-preview coverage; verify no-store responses.
- Proposed commit: feat: add authorized resident export actions

### Batch 5 — Interface and translation

- [ ] Add dedicated view, index link, localized labels, dynamic summary, preview invalidation and Select All.
- [ ] Verify browser flow, 742-resident example, checklist-only updates without query, disabled download on invalid/stale/over-budget state and existing import/index behavior.
- Proposed commit: feat: add resident export interface

### Batch 6 — Closeout

- [ ] Run targeted tests and synthetic resource benchmark, then full regression; verify CRUD/import and RBAC remain intact.
- [ ] Document implemented usage/configuration and deployment steps; do not describe unfinished functionality as current.
- [ ] Record actual commit hashes, owner-local test commands/results and remaining manual/deployment limitations.
- Proposed commit: docs: document resident export workflow

## 6. Verification and delivery rules

Work exclusively on dev; preserve existing changes; no force push, unrelated edits or destructive database commands. Before implementation, verify local branch/status and test DB isolation with owner. Provide synchronization separately:

```sh
git pull --ff-only origin dev
```

Provide grouped targeted lint, applicable migration and test commands per batch. For backend functional tests use `php -d output_buffering=65536 vendor/bin/codecept run -c tests/backend functional` with the relevant target. Full regression belongs to closeout. Verify remote dev HEAD after delivery.

Initial planning limitation: GitHub source inspection is not a local checkout or hosting benchmark. Actual query plans, installed runtime, local working tree and test execution remain unverified. Hosting capacity is unknown; use the approved assumed limits. Runtime verification is owner-local; group related implementation steps and provide all verification commands in one shell block, separately from synchronization.


### Batch 1–2 — combined source delivery (2026-12-06)

- [x] Owner directed grouped batches, assumed hosting limits and local testing; no hosting benchmark prerequisite.
- [x] Source commit `d262e6c68d0647a114692fd057d6e1650564ebe9`: ResidentExportForm, backend params and ResidentExportFormTest. Reuses ResidentSearch without changes; bounded ID preview, literal prefix and dynamic limit-plus-one export query. Reviewed changed file diff; only three source/test/config files.
- [x] Owner-local lint and targeted backend unit verification passed; see correction evidence below.
- [ ] Writer must enforce overflow and zero-result rejection before delivery; actual row batching and workbook resource handling belong to next batch. Concurrent-change and broader reference-filter coverage remain open.


### Batch 3–5 — combined source delivery (2026-12-06)

- [x] Owner requested combined workbook, controller/RBAC and UI delivery; Export Residents button immediately follows Import Residents on index.
- [x] Source commit `8c61725f7e040c77df91ca1a7803d1728b8837c0`: workbook, bounded batch reads, recheck and overflow rejection, explicit string cells, localized headers and reference labels, private stream response, POST preview/download, GET page, separate RBAC permission, Indonesian translations and dynamic checklist summary.
- [x] RBAC default grants to administrator and manager, following restore-permission convention; ordinary user not granted export. Existing import access remains unchanged.
- [x] Added ResidentExportTest and ResidentExportAccessCept; reviewed scope of source diff.
- [x] Owner-local lint, development RBAC migration and targeted form/workbook/access tests passed after correction; browser verification remains open.
- [ ] Full regression, resource benchmark on synthetic local data and documentation closeout remain Batch 6. No production hosting benchmark required.


### Batch 3–5 correction — 2026-12-06

- [x] Owner-local PHP lint passed (12 files); development RBAC migrations passed; ResidentExportFormTest passed (3 tests, 68 assertions), ResidentExportTest passed (2 tests, 23 assertions).
- [x] Functional export failed at preview DOM assertion after HTTP 200; import test expected Download Template on index although current import page contains it. Test database migration failed at restore migration due to absent starter-kit roles despite recorded migration history; cause of divergence not confirmed.
- [x] Owner explicitly changed permission to resident.create. Reuse same global access rule and controller/index checks as import; revoke/create test verifies actual permission boundary. Preserve historical migration and add targeted forward cleanup (irreversible because custom grants cannot be recovered).
- [x] Owner-local correction verification passed: seven PHP lint checks, development permission cleanup migration, ResidentExportFormTest 3/68, ResidentExportTest 2/23, ResidentExportAccessCept 1/34, ResidentImportAccessCept 1/29. Total 7 tests, 154 assertions. Browser and full regression remain pending.


### Batch 6 — closeout verification gate

- [x] Record owner-reported targeted verification for correction commit `ba5970b6862166c513ff9ff451e927630919fc56`.
- [x] Owner-local full Codeception regression passed: 140 tests, 20710 assertions, 70.196 seconds, 166.65 MB reported process memory.
- [x] Owner confirms JavaScript interactions and browser XLSX download successful.
- [ ] Benchmark synthetic maximum-size workbook locally. Full-suite memory and small-fixture memory figures are not maximum-size benchmarks.
- [x] Documented test RBAC history/fixture discrepancy independently; do not reset or manually mark migrations. Development cleanup migration passed; test migration discrepancy remains unresolved, but full regression passed using existing fixtures. No test migration success claimed.


### Owner-approved browser revision

- Replace prefix-only filter with required start/end range for name, birthplace, father, mother, NIK and birth date. Text upper endpoint includes matching final prefix; NIK/date inclusive exact bounds. Validate order using database collation for text.
- Remove standalone NIK/date optional inputs; retain both output columns. Collapse remaining optional filters. Render all 18 checkboxes explicitly and verify four defaults in functional test.
- Prior targeted PASS remains historical; rerun revised tests and browser checks before closeout. No schema, permission or resource budget changes.


### Checklist UI correction

- Owner browser report: checklist disappears and displays 5 after initialization. Source confirms duplicate ID resident-export-columns on both checkbox container and total-column summary; update() sets textContent on the first matching element and destroys its children. Separate all summary IDs into resident-export-summary-*; preserve calculation and form submission.
- Use native checkbox markup with explicit associated labels and Bootstrap form-check layout. Functional test asserts unique container/summary IDs, all 18 names/values/labels and four defaults. Browser verification and local test rerun pending. No model/controller/schema changes.

- [x] Owner verified checklist renders in browser: 18 visible options, four defaults checked, indeterminate Select All, range inputs and collapsed optional panel. Correction commit `9809cbcb80c0ae9529cc447b1df95f3a7cca939d` passed two PHP lint checks and targeted local tests: ResidentExportFormTest 4/77, ResidentExportTest 2/23, ResidentExportAccessCept 1/80 (7 tests, 180 assertions). Actual browser interaction/download, maximum-size benchmark and full regression remain pending.


### Batch 6 — owner verification (2026-12-06)

- [x] Browser JavaScript interactions and actual Excel download confirmed successful by owner.
- [x] Full local regression PASS: 140 tests, 20,710 assertions, no failures/errors, 70.196 seconds, 166.65 MB reported process memory; includes export, import, CRUD, translations, concurrency, backend/frontend acceptance and API suites.
- Functional scope verified; remaining item is maximum-size synthetic resource benchmark. Hosting capacity remains assumed, not measured; retain 1000 rows / 10000 cells / 100 batch size. No deployment or test migration reconciliation claimed.
