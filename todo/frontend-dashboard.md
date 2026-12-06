# TODO — Frontend Demographic Dashboard

Status: scope approved by owner, 2026-12-06. FD.1 through FD.7 functional and regression verification passed; owner declared dashboard finished. Browser and query profiling details not independently reported.

## 0. Scope and implementation contract

- [x] Public, read-only dashboard at existing frontend site/index; no login, filters, CRUD, individual detail links or report generation.
- [x] Dataset represents one village within one district, regency/city and province. Exclude geographic distribution charts and geographic filters.
- [x] Use server-side aggregate statistics and the existing Flot dependency (npm-asset/flot) and common/assets/Flot.php. No new chart library or dependency.
- [x] Use the existing Bootstrap 4, AdminLTE, Font Awesome, Yii2 MVC, translation and asset conventions.
- [x] Include all agreed indicators below; five calendar years including the current year, annual event buckets; population pyramid with five-year age groups.
- [x] Owner approved incremental implementation with related tasks batched for efficiency.
- [x] Review root AGENTS.md, engineering principles, tests/AGENTS.md, existing dashboard placeholder, declared dependencies, demographic models/query scopes and dummy dataset documentation; confirm dev exists.
- [ ] Before implementation, recheck dev HEAD, local working tree where available, applicable instructions, README, testing principles, suite configuration, fixtures, reference labels/helpers and actual asset usage.
- [ ] Verify Flot asset distribution and required chart options/plugins in installed environment; prefer existing assets and only register additional already-installed scripts if necessary. Use bar visualization rather than requiring a new doughnut plugin.
- [ ] Confirm dedicated TEST_DB_* connection before any test writes; use synthetic fixtures, no production data.

### Architecture and statistical contract

Proposed files: frontend/controllers/SiteController.php (existing actionIndex), frontend/models/Dashboard.php (new yii\base\Model for aggregate read model), frontend/views/site/index.php (existing), frontend/views/site/_dashboard/ partials (_summary.php, _population.php, _events.php, _distribution.php as needed). Reuse common/assets/Flot.php, existing common model/query scopes and helpers. Keep SQL out of views; thin controller; no new API, service hierarchy, repository layer, database migration, or RBAC change planned. Use ActiveQuery/Query Builder, yii\db\Expression, ArrayHelper, Json, View::registerJs, AssetBundle, formatter and Yii::t as appropriate. Aggregate in SQL where practical; never serialize individual rows to the browser.

Use a consistent application-local as-of date. Population characteristics use non-deleted living residents (Resident::find()->alive()); BaseQuery excludes soft-deleted rows by default. Family count is non-deleted administrative family records; family membership uses FamilyMember::find()->current(as-of date), living residents and non-deleted families. Deduplicate residents within a family and avoid join multiplication. Average family size = qualifying membership count / non-deleted family count; no families means not applicable. Include zero-member families separately when present so distribution reconciles with family count. This is a proposed edge-case convention, not a new domain rule.

Count dated marriage, divorce and death events, not record creation dates, and exclude future events. Use confirmed(), divorced() and byDeathPeriod() as applicable. Historical events remain countable irrespective of current life/marital status; proposal/engagement-only records do not count as marriages. Use annual buckets for current year minus four through current year, zero-fill missing years, and label current year as partial. All-time dummy event totals are not automatically the five-year or current-year totals.

Keep unknown/null values visible as appropriate, distinguish unavailable data from zero, and exclude missing/invalid/future birth dates from age calculations with an unknown-age count. Use reference/helper labels rather than hardcoded codes, and meaningful order for ordinal categories. Disability counts are distinct living residents per type; multiple types can overlap. Public output contains aggregates only; avoid small-cell cross-tabulation and personal identifiers. Consider disclosure risk for very small sensitive groups; any material suppression policy or changed indicator scope needs owner agreement.

## 1. FD.1 — Dashboard foundation and KPI summary

- [x] Implement frontend Dashboard read model and prepare aggregate data in SiteController::actionIndex().
- [x] Replace placeholder with responsive dashboard shell; retain existing frontend layout and behavior of unrelated actions.
- [x] Display living population, families, male and female population, current-year marriages, divorces and deaths, average family size.
- [x] Handle unknown sex, empty database, zero denominator, soft-deleted data and historical events correctly.
- [x] Register existing chart assets only where needed; ensure translated titles/labels, formatted counts and no individual data in view payload.
- [x] Add focused tests for counts, date boundaries, guest access and read-only response. Verify and commit logical batch.

## 2. FD.2 — Population structure

- [x] Population pyramid: horizontal bars, male/female mirrored around zero, five-year groups (0–4 through 70–74, 75+), symmetric axis and absolute count labels/tooltips; account for unknown sex/age outside plotted groups.
- [x] Age composition: stacked bar for 0–14, 15–64, 65+ with unknown age separately reported; age as of request date.
- [x] Marital status: horizontal bar using existing MaritalStatusHelper labels; living residents only; unknown category retained.
- [x] Test birthday boundaries, null/future dates, sex categories, living/soft-deleted scopes and reconciliation. Commit logical batch.
- [ ] Verify chart rendering in browser (also tracked in FD.7).

## 3. FD.3 — Demographic events

- [x] Marriage/divorce trend: two-series line chart using marriage_date and divorce_date, annual counts for five calendar years.
- [x] Mortality trend: separate line chart using death_date and same period.
- [x] Show partial current year, zero-filled missing years, integer count axes; KPI year counts reconcile with last trend bucket.
- [x] Test proposal-only events, events ended by death/divorce, soft deletes, future dates, year rollover and historical events of deceased residents. Verify and commit logical batch.

## 4. FD.4 — Socioeconomic distribution

- [x] Education: horizontal bars in reference/educational order, all relevant categories, unknown included; label as recorded education of living residents, not adult attainment rate.
- [x] Occupation: horizontal bars, top ten known categories plus Other and Unknown as needed; deterministic ties.
- [x] Income: ordered bars using existing income reference categories; distinguish unknown from zero income.
- [x] Test reference labels, category ordering, null categories, top-N reconciliation and living/soft-deleted scopes. Verify and commit logical batch.

## 5. FD.5 — Resident characteristics

- [x] Religion: horizontal bars for recorded categories including unknown.
- [x] Blood type: column chart using existing helper categories including unknown.
- [x] Nationality: bar chart (or doughnut only if existing assets support it without new dependencies); include unknown and meaningful labels.
- [x] Disability: horizontal bars by type, distinct living residents per type; clearly label overlapping categories and unique total if shown; do not imply additive total.
- [x] Test null/reference categories, duplicate/overlapping disability links, deleted links/residents, and aggregate-only public payload. Verify and commit logical batch.

## 6. FD.6 — Family composition

- [x] Family-size column chart: 1–6 members and 7+, plus zero-member category if needed; current qualifying memberships only.
- [x] Reconcile chart totals with family KPI and weighted membership counts before bucketing; ensure average uses same population and denominator.
- [x] Test ended/future memberships, deceased residents, soft-deleted families/memberships, duplicate joins, empty families and empty dataset. Verify and commit logical batch.

## 7. FD.7 — Integration, verification and closeout

- [x] Assemble layout: summary, full-width pyramid, event trends, population/social distributions and family-size chart; omit geographic section. Use responsive Bootstrap cards, consistent colors, legible labels and meaningful empty states.
- [ ] Verify Flot render/resize, tooltip and axis behavior, mobile/desktop layout, localization, no JavaScript errors, and no missing asset requests in browser.
- [x] Review public response/HTML/JS for absence of names, identity numbers, family numbers, addresses, individual IDs/UUIDs or individual records; verify no dashboard write paths or detail links.
- [ ] Check query counts, joins, aggregate execution and relevant indexes; avoid N+1 and full-record materialization. Cache only if measurement justifies it, using Yii cache; obtain approval for material scope changes.
- [x] Verify deterministic dummy scenario in disposable environment when available: 200 resident rows, 180 living, 20 deceased, 50 families, 60 marriage rows of which 55 are dated marriage events in the documented scenario, 20 disability links. Compare event-period counts against actual fixture dates; do not assume all-time counts belong to current year.
- [x] Run lint, targeted tests, affected frontend functional suite and relevant regression suites per AGENTS.md and tests/README.md. Preserve unrelated tests and application behavior.
- [x] Update relevant documentation describing implemented behavior only; review final diff, record test commands/results and remaining limitations.
- [x] Commit verified logical changes with English messages; verify remote dev HEAD after authorized push. Provide separate git pull --ff-only origin dev command and grouped verification commands.
- [ ] Mark roadmap complete only after required verification; retain blocked/unverified checklist items with reasons.

## Workflow and verification log

Related items may be implemented and tested together within a coherent batch; adjacent batches may share a working session, but preserve small, reviewable logical commits and verify each change. No need for repeated approval within approved scope; seek approval for material scope changes. Follow root AGENTS.md, tests/AGENTS.md and repository branch restrictions. Record date, changed files, test commands/results, commit SHA and any owner-side verification for each batch. If runtime is unavailable, report it explicitly and leave verification unchecked.

- 2026-12-06: owner approved public aggregate-only dashboard, single-village scope, no filters, read-only behavior, five-year time series, population pyramid, proposed layout/structure, all non-geographic indicators and incremental batches. Roadmap prepared. No implementation, dependency changes or runtime tests performed.

### FD.1 source implementation (2026-12-06)

Dashboard read model, existing site action, eight responsive KPI cards, Indonesian translations and focused frontend functional coverage prepared. Reuses canonical scopes, distinct current living family memberships, and database aggregation; no Flot registration until a chart is introduced in FD.2. Existing HomeCept placeholder assertion replaced with KPI assertions; login/navigation coverage retained. Source diff reviewed; PHP 8.4.24 lint passed for all seven changed PHP files using temporary copies whose Git blob hashes matched the proposed commit. Repository runtime, installed vendor assets and dedicated test database are unavailable in this session. Leave FD.1 verification/checklist open until owner-side functional tests and applicable runtime checks pass. No schema, dependency, RBAC or unrelated changes.

### FD.1 owner verification (2026-12-06)

Owner reported all seven PHP lint checks passed; DashboardSummaryCept passed 1 test / 15 assertions, HomeCept passed 1 test / 16 assertions, full frontend functional suite passed 4 tests / 44 assertions (includes targeted tests). FD.1 functional scope closed. Browser/layout verification remains in FD.7. Owner will execute runtime tests locally; provide grouped commands and separate sync command, without provisioning another database in the agent environment.

### FD.2 source implementation (2026-12-06)

Population pyramid, age composition and marital status aggregates and presentation added in one batch. Existing Flot bundle registered on the dashboard; no new packages. SQL age aggregation uses MySQL TIMESTAMPDIFF with one shared request date. Unknown age and known-age/unknown-sex counts are separate to reconcile pyramid totals. Age segments use Flot partial bars with explicit baseline coordinates; no additional stack dependency. Aggregate text/table alternatives are available. Added focused functional coverage for age boundaries, unknowns, soft deletes, deceased records, totals and public response. Owner-side PHP lint, functional tests and browser verification remain pending; keep FD.2 checklist open.

### FD.2 owner verification (2026-12-06)

Owner reported all six PHP lint checks passed; PopulationStructureCept passed 1 test / 22 assertions and full frontend functional suite passed 5 tests / 66 assertions (includes targeted test). FD.2 functional scope closed; actual browser rendering remains unverified and is tracked in FD.7.

### FD.3 source implementation (2026-12-06)

Added five calendar years of marriage, divorce and death aggregates, using three grouped queries with existing event scopes and the same request date as KPI cards. Separate two-series marriage/divorce and single-series mortality line charts use existing Flot, explicit integer ticks, zero-filled years, partial-year markers and aggregate table alternatives. Added focused functional coverage for empty periods, boundary dates, historical events, proposal-only records, soft deletes, future dates, year rollover and KPI reconciliation. Source review only; owner-side lint, functional and browser checks remain pending. No new packages or schema changes.

### FD.3 owner verification (2026-12-06)

Owner reported all six PHP lint checks passed; DemographicEventsCept passed 1 test / 21 assertions; full frontend functional suite passed 6 tests / 87 assertions (includes targeted test). Functional scope closed; browser verification remains in FD.7.

### FD.4 source implementation (2026-12-06)

Added education, occupation and income distributions with living-resident SQL aggregation and active reference labels. Education has no rank column: use reference insertion (id) order, matching the seeded educational sequence; custom categories follow their insertion order. Income uses canonical referenceOptions() ordered by min_amount; unknown is separate from zero income. Occupation uses top ten populated categories, stable ties by catalogue title/id, and separate remaining-category and unknown totals. The remaining-category label is distinct from the existing Lainnya reference. Missing/inactive references count as unknown. Three horizontal Flot charts and aggregate text alternatives use existing assets. Added functional coverage for ordering, empty population, top-N ties, deleted references and residents, unknown and reconciliation. Source review only; owner-side lint and functional tests remain pending; browser checks in FD.7. No dependencies or schema changes.

### FD.4 owner verification (2026-12-06)

Owner reported all six PHP lint checks passed; SocioeconomicDistributionCept passed 1 test / 20 assertions; full frontend functional suite passed 7 tests / 107 assertions (includes targeted test). Functional scope closed; browser checks remain in FD.7.

### FD.5 source implementation (2026-12-06)

Added religion, nationality and blood type distributions using the existing aggregate helper and canonical references/codes. Explicit unknown blood code, null and unrecognized codes merge into one unknown bucket. Disability counts use active links to living non-deleted residents and active disability references; distinct residents per type and a separate distinct overall total. Categories overlap by design. Schema already enforces unique resident/type pairs; tests cover multiple types and excluded deleted links/references/residents without defeating this constraint. Extracted the existing FD.4 bar presentation into a shared _bars partial to avoid duplication; added column orientation for blood types, preserving prior chart IDs and behavior. Added functional tests for empty state, unknowns, exclusions, reconciliation, overlap and public payload. Source review only; owner-side lint and functional tests pending; browser checks remain in FD.7. No schema or package changes.

### FD.5 owner verification (2026-12-06)

Owner reported all eight PHP lint checks passed; ResidentCharacteristicsCept passed 1 test / 30 assertions; SocioeconomicDistributionCept passed 1 test / 20 assertions; full frontend functional suite passed 8 tests / 137 assertions (includes targeted tests). Functional scope closed; browser checks remain in FD.7.

### FD.6 source implementation (2026-12-06)

Added family-size column chart through shared _bars partial, using a shared currentFamilyMembers query in the summary and family composition. A grouped SQL subquery counts actual sizes of all active families, including zero-member families, and an outer grouped query returns size frequencies only. Buckets 1–6 and 7+ are zero-filled; zero-size category is shown when applicable. Exact weighted member total before bucketing preserves average reconciliation. Added functional tests for empty data, zero members, all buckets, larger families, duplicate memberships, half-open dates, deleted rows, deceased residents, aggregate totals and public payload. Source review only; owner-side lint and functional tests pending; browser checks remain in FD.7. No schema or package changes.

### FD.6 owner verification (2026-12-06)

Owner reported six PHP lint checks passed; FamilyCompositionCept passed 1 test / 23 assertions; DashboardSummaryCept passed 1 test / 15 assertions; full frontend functional suite passed 9 tests / 160 assertions. Functional scope closed.

### FD.7 integration (2026-12-06)

Reviewed dashboard models, views, asset registration and schema indexes. Reuse event and family aggregates in dashboardData() rather than five redundant KPI queries. Existing standalone summary() contract retained. Centralize plot initialization on dashboard only, observe container resize (including sidebar), and reveal aggregate fallback when Flot fails. Encode reference labels for chart tick markup; tooltip uses raw text through jQuery.text(). No new dependencies, schema changes, cache or filter. Added rollback-only deterministic dummy integration test with fixed 2026-12-06 as-of date, actual fixture event periods, public response and identifier checks. Source review completed; runtime query profiling, installed asset/browser checks, local lint and regression remain pending. Do not mark final closeout complete until evidence is received.

### FD.7 owner verification (2026-12-06)

Owner declared dashboard finished and supplied passing lint (8 files), DashboardIntegrationCept (1 test / 1528 assertions), frontend functional (10 / 1690), common unit (64 / 8790), console unit (1 / 9), and backend functional (24 / 3728) results. Regression total excluding repeated targeted test: 99 tests / 14217 assertions. Browser rendering and runtime query profiling were not separately reported; retain those checks as unverified rather than asserting results.
