# TODO — Frontend Dashboard Enhancement (FD.8–FD.13)

Status: owner approved the dashboard layout and requested a shared Indonesian default and a roadmap before implementation. This document records planned work, not implemented behavior.

## Baseline and scope
- [x] Confirm dev HEAD and inspect shared locale configuration and Indonesian message catalogs.
- [x] Record owner approval of the dashboard layout and common-only locale configuration.
- [x] Record initial translation gaps: empty Search, Create Rule and Rules entries; Reset password typo; inconsistent Male/Female, Username and Password terminology. Actual usage still needs auditing.
- [ ] Close the previous navigation roadmap after confirming remaining browser checks; owner reports the display is correct, but explicit fallback and resize checks are not yet reported.
- [ ] Recheck dev HEAD, applicable AGENTS.md, documentation, dependencies and tests before implementation.

Preserve the three peer public pages and Login/Logout as the last sidebar item. Keep existing eight KPIs and thirteen charts across the public pages. The overview gains concise indicators and previews without replacing the detailed pages. Use existing Yii2 MVC, Flot, Bootstrap 4, AdminLTE and Font Awesome. No schema changes, new dependencies unless justified, geographic charts, resident-level disclosures, external AI or historical estimates unsupported by data.

## FD.8 — Shared default language and translation coverage
- [x] Set language to id-ID in common/config/base.php; preserve sourceLanguage en-US.
- [x] Disable automatic browser language preference in common/config/web.php; do not add frontend locale configuration or duplicate LocaleBehavior.
- [ ] Preserve explicit locale cookie, profile preference and force-update behavior; verify fresh guests, English browser preference and explicit locale changes.
- [ ] Audit all active public frontend routes, layouts, authentication pages, form labels, validation, flash messages, error/empty states, ARIA labels, chart labels/tooltips, legends and JavaScript-visible strings.
- [ ] Compare used Yii::t keys against common/messages/id/frontend.php and common/messages/id/common.php; inspect missing, empty, obsolete and inconsistent entries. Include other message categories if used by frontend.
- [ ] Correct all active translation gaps and inconsistent terminology; preserve placeholders, markup and English source keys; do not blindly delete unused inherited messages.
- [ ] Audit reference labels stored in database separately from UI messages; preserve canonical reference data and avoid schema changes.
- [ ] Check shared backend Indonesian catalog and user-visible messages affected by the global default; cover inherited configuration in other applications and locale-sensitive console/API behavior where applicable.
- [ ] Verify Indonesian number, percent and date formatting through existing Yii formatter and Intl.NumberFormat; do not change timezone as part of locale work.
- [ ] Add focused locale/translation regression tests; lint, review and commit.

## FD.9 — Derived demographic indicators
- [x] Reuse living-resident and age aggregation scopes in frontend/models/Dashboard.php; compute overview data without loading unrelated detailed distributions or individual records.
- [x] Sex ratio = male / female * 100 (males per 100 females); unknown sex is reported separately.
- [ ] Productive-age share = ages 15–64 / known-age population * 100; explicitly label denominator and show unknown-age count.
- [x] Dependency ratio = (ages 0–14 + ages 65+) / ages 15–64 * 100; this is demographic, not actual economic dependence.
- [x] Child and older-age shares use known-age population as denominator; aging index = ages 65+ / ages 0–14 * 100 if useful for overview supporting data.
- [x] Preserve average family size and existing event KPI definitions; avoid duplicating cards.
- [x] Zero denominator => unavailable, not zero; valid zero numerator => zero. Round only for display. Keep same as-of date and reconcile counts.
- [ ] Add deterministic tests for age boundaries, unknown age/sex, empty population, zero denominators, soft deletes and numeric reconciliation; lint, review and commit.

## FD.10 — Automatic narrative
- [x] Generate concise translated template-based narrative from the same overview aggregates; no AI or external service.
- [x] Cover population, families, average family size, productive-age share and dependency ratio where available.
- [x] Omit or explicitly explain unavailable indicators; avoid implying actual financial dependence or unsupported conclusions.
- [x] Use Yii::t placeholders, formatter and HTML encoding; test Indonesian/English, empty and partial data, and privacy.
- [x] Review and commit.

## FD.10.1 — Rule-based narrative service (owner approved)
- [x] Move narrative decision rules to frontend/services/DemographicNarrativeService.php.
- [x] Prepare narrative in SiteController; keep view presentation-only.
- [x] Compare recorded sex counts, identify largest age group or ties, and disclose incomplete data.
- [x] Preserve localized population, family, productive-age and dependency information; use no arbitrary thresholds or AI.
- [x] Add Indonesian translation templates and focused unit/functional coverage.
- [x] Owner local PHP lint (7 files) and frontend functional verification (10 tests, 1786 assertions).
- [x] Resolve frontend unit suite bootstrap failure and run narrative unit test.
- [ ] Browser review.

## FD.10.2 — Frontend unit bootstrap repair (owner approved)
- [x] Compare frontend, common and backend unit configurations.
- [x] Replace the missing frontend unit configuration reference with the existing common unit application, matching the backend pattern.
- [x] Preserve the shared TEST_DB_* connection override and session-free identity configuration; leave functional configuration and suite transaction settings unchanged.
- [x] Document the targeted verification commands.
- [x] Owner local PHP lint and narrative unit test execution.
- [x] Owner local frontend functional regression.
- [ ] Explicit dedicated test database confirmation (existing guarded dashboard tests passed).

## FD.11 — Overview charts and socioeconomic previews
- [ ] Add sex composition chart, including unknown sex; prefer donut only if existing Flot assets support it, otherwise use compact stacked bars.
- [ ] Add compact age composition chart (0–14, 15–64, 65+), explicitly account for unknown age.
- [ ] Provide concise dominant education, occupation and income previews using existing reference aggregates; exclude unknown from dominant known category selection, show unknown counts separately, handle ties deterministically and distinguish no income from unknown.
- [ ] Label denominators, avoid misleading comparisons, maintain aggregate table/text alternatives, empty states, localized tooltips and resize behavior.
- [ ] Keep complete detailed charts on Population and Socioeconomic pages; preserve existing chart IDs/contracts where practical.
- [ ] Add focused aggregate and rendering tests; review query scope and commit.

## FD.12 — Approved overview layout
- [ ] Dashboard heading and as-of date.
- [x] Narrative summary.
- [ ] KPI row: living population, families, males, females.
- [ ] Indicator row: sex ratio, productive-age share, dependency ratio, average family size.
- [ ] Two compact charts: sex and age composition.
- [ ] Three compact previews: dominant education, occupation and income.
- [ ] Current-year event cards: marriages, divorces, deaths.
- [ ] Existing five-year marriage/divorce trend and mortality trend.
- [ ] Use responsive Bootstrap cards and existing visual conventions; ensure mobile stacking, accessible headings, no horizontal overflow, and no nested sidebar menus.
- [ ] Verify all existing indicators remain available and navigation/login behavior is preserved; review and commit.

## FD.13 — Documentation, integration and regression
- [ ] Update docs/frontend-dashboard.md and relevant locale/configuration documentation to describe implemented behavior and statistical definitions.
- [ ] Update existing functional tests without weakening aggregate-only/privacy assertions; verify new indicators, narrative, chart markup, locale and empty states.
- [ ] Run changed PHP lint and relevant JavaScript syntax checks; targeted frontend tests, full frontend functional suite, affected backend/common tests and final regression per AGENTS.md and tests/README.md.
- [ ] Verify dedicated TEST_DB_* database before test writes; do not use production data or destructive resets.
- [ ] Owner browser verification: Indonesian first visit, explicit locale override, all three pages, login/logout, chart rendering/fallback/tooltips, desktop/mobile widths, sidebar resize and console/network errors.
- [ ] Review query counts and performance locally; avoid N+1, full record materialization and unnecessary chart duplication.
- [ ] Record actual commands, results, limitations and commit hashes per batch; mark only verified work complete.
- [ ] Verify remote dev HEAD and provide separate git pull --ff-only origin dev command plus grouped verification commands.

## Workflow
Related tasks may be batched into coherent commits for speed. Work exclusively on dev, use English source/comments/tests/commit messages, preserve unrelated changes, and never force-push. Follow root and test instructions. No runtime verification is claimed in this planning commit. Future indicators requiring reliable historical population, births, migration or area data remain out of scope.

### FD.8 implementation progress

Shared locale configuration commits: `8db66c872ddd178f82eb2fb5a69690400d2e74ed` and `36605e04274f5b4665de7ecf41f5eaa2d75abec4`. Added the identified missing frontend translations and standardized selected authentication and demographic terms. Frontend functional Login and Signup assertions now use localized messages. Full translation audit, backend/other locale-sensitive regression, and runtime verification remain open.

### FD.9 implementation progress

Overview payload now contains unrounded demographic indicators, known and unknown age counts, and grouped age totals. The shared age/sex aggregate query is reused by population structure; the existing summary and dashboardData contracts remain unchanged. Extended DashboardSummaryCept with empty-data and birthday-boundary checks, unknown age, zero denominator and ratio reconciliation. Display labels and remaining edge-case/runtime verification stay open until subsequent batches.

### Owner local verification — FD.8 and FD.9

The owner reported all seven changed PHP files passed lint and the full frontend functional suite passed using Codeception 5.3.7: `OK (10 tests, 1766 assertions)`, 2.218 seconds, 32 MB memory. This verifies the current frontend functional changes through commit `e441625432b1908fb0c4d6a7d55487de552cf7c6`. Complete translation audit, explicit locale preference coverage, backend/common regression, and indicator presentation remain open. FD.10 narrative presentation is under discussion; no scope change or implementation is recorded yet.

### FD.10 implementation progress

The dashboard now renders a short narrative above the KPI cards using the existing overview aggregates, localized formatting and English/Indonesian templates. The average family size is omitted if unavailable; unknown ages are disclosed, and unavailable age indicators or dependency ratios are explained. No database queries, new packages, AI services or resident-level data were added. Added presentation assertions in DashboardSummaryCept for both locales and empty/partial data. Diff review and remote commit are source-level only; PHP lint, functional execution and browser confirmation remain open.

### FD.10.1 implementation progress

Owner approved rule-based NLG. A single frontend service produces localized text and separate completeness notes; the controller passes the result to the presentation-only partial. Comparisons are limited to known data; ties are explicit, and no causal or socioeconomic conclusions are generated. No schema, dependencies or new queries. Unit and functional test code added; runtime verification remains pending.

### Owner local verification — FD.10.1

The owner reported seven changed PHP files passed lint. Codeception 5.3.7 frontend functional suite passed: `OK (10 tests, 1786 assertions)`, 2.408 seconds, 32 MB memory. The targeted frontend unit test `DemographicNarrativeServiceTest` stopped at bootstrap with `Tests: 1, Assertions: 0, Errors: 1`: `tests/config/frontend/unit.php:13` requires missing `tests/config/unit.php`. No unit assertions ran. This is a pre-existing suite configuration issue; do not count unit verification as passed. A narrowly scoped configuration repair requires review/owner approval before implementation. Browser verification remains open.

### FD.10.2 implementation progress

The frontend unit config previously merged web and console configuration and required a nonexistent `tests/config/unit.php`. It now delegates to `tests/config/common/unit.php`, as the backend unit config already does. The common configuration retains `tests/config/base.php` TEST_DB_* overrides and the session-free user component. No new suite, migration, database reset, functional configuration change or application configuration change was introduced. Runtime verification remains pending; see tests/README.md for commands.

### Owner local verification — FD.10.2

After synchronizing the corrected frontend unit configuration at `1de2028be1c280bfebaab2da2b76650377d24b83`, the owner reported PHP lint passed for `tests/config/frontend/unit.php`. Codeception 5.3.7 targeted narrative unit test passed: `OK (1 test, 13 assertions)`, 0.044 seconds, 14 MB. Full frontend functional suite passed: `OK (10 tests, 1786 assertions)`, 2.049 seconds, 32 MB. Combined: 11 tests and 1799 assertions, no errors or failures. The previously reported missing-config bootstrap error is resolved. Existing guarded dashboard tests passed; separate explicit database confirmation and browser review remain open. FD.11 implementation has not started.
