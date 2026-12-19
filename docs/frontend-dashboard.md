# Public village dashboard

The public frontend displays eight KPI cards and thirteen charts across three peer pages for a single village:

- Dashboard (`site/index`): eight KPIs, a short demographic narrative and two event trend charts.
- Population (`site/population`): population pyramid, age composition, marital status and family size.
- Socioeconomic (`site/socioeconomic`): education, occupation, income, religion, nationality, blood type and disability.

Login (or Logout for authenticated users) remains the last sidebar item. Each page has its own active navigation state.

It is public and read-only; no geographic comparisons, filters or individual detail links are provided. It uses the existing Flot asset, Bootstrap 4 and AdminLTE. No additional database migrations or packages are required beyond ordinary project setup. Authenticated frontend users see a Backend link in the upper-right navbar, using the configured backend URL. Backend authentication and authorization remain unchanged.

## Statistical definitions

- Population distributions use living, non-deleted residents. Age is calculated on the request date; missing ages and unknown codes are accounted for separately.
- Family statistics include non-deleted administrative families; current memberships have inclusive start and exclusive end dates. Only living, non-deleted members count, deduplicated within each family. Zero-member families remain in the denominator; 7+ is only a display bucket.
- Marriage, divorce and death trends use event dates, not creation dates or current status. Five calendar years include the current partial year; missing years have zero events. Future dates are excluded.
- Education follows reference insertion order (no rank column); income follows minimum amount. Occupation displays ten populated categories plus remaining and unknown categories where applicable.
- Religion, nationality and blood type include unknown values. Disability types may overlap; the distinct total counts living residents with active links to active reference types.

The narrative uses existing aggregate counts and translated templates through `frontend/services/DemographicNarrativeService.php`. The controller prepares text and completeness notes before rendering. The service compares recorded sex counts and identifies the largest known-age group, explicitly handling ties and missing data. It does not use AI, random selection or external services. It describes registered families, average current living family membership, the proportion aged 15–64 among residents with known ages, and the number aged 0–14 or 65+ per 100 residents aged 15–64. Unknown ages are reported separately; undefined ratios are explained rather than displayed as zero. This is an age-based ratio, not a measure of actual financial dependence.

## Implementation

Dashboard model uses database aggregation and existing query scopes. The controller renders page-specific aggregate payloads; event and family KPI values reuse the existing aggregate calculations. The combined dashboardData method remains available for existing callers. Views contain no resident-level data or database queries. Flot receives aggregate counts and reference labels; text/table alternatives are available. No cache is enabled. Small aggregate groups may still permit inference in a small village; do not introduce individual drill-downs or cross-tabulations without review.

## Verification

See [navigation roadmap](../todo/frontend-dashboard-navigation.md) and [original roadmap](../todo/frontend-dashboard.md) for current results and outstanding checks. Use the existing [test workflow](../tests/README.md). DashboardIntegrationCept runs the optional deterministic seed migrations in a rollback-only transaction on the configured dedicated test database. It requires ordinary reference migrations and no previously installed dummy dataset in that database. It does not modify migration history. It verifies fixed-date totals, event periods, chart markup and absence of fixture identifiers in the public response.

Browser checks (not covered by the PhpBrowser functional suite): use a disposable local development dataset, open the frontend as a guest, inspect all thirteen charts and aggregate alternatives, verify pyramid symmetry and age segments, integer axes and five-year markers, hover tooltips, sidebar toggle and desktop/mobile widths, English/Indonesian labels, browser console and asset network requests. Verify empty-state behavior on a separate empty dataset if available. Use Yii debug profiling locally to inspect actual query counts and latency; never enable debug tooling publicly. No production data or destructive reset is needed.
