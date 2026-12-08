# Public demographic navigation

Approved scope: split the public dashboard into three peer pages, preserving existing aggregate statistics and keeping Login last. No database or backend changes.

## Batch 1 — Plan
- [x] Confirm `dev` and agree on the page split.
- [x] Document scope and checklist.

## Batch 2 — Implementation
- [x] Dashboard: summary and event trends.
- [x] Population: population structure and family composition.
- [x] Socioeconomic: distribution and resident characteristics.
- [x] Reuse chart initialization and existing partials.
- [x] Add peer navigation, active states and translations; keep Login last.
- [x] Update public dashboard documentation and relevant tests.
- [x] Review proposed implementation diff.

All thirteen charts are retained (2 + 4 + 7). No geographic charts are added because the dataset represents a single village. Each page loads only its relevant aggregate data; the combined model method remains compatible. Existing chart IDs and aggregate alternatives are unchanged. Runtime verification requires the owner’s local environment.

## Batch 3 — Verification
- [x] PHP 8.4.24 lint of the three page views, shared plot partial and HomeCept (5 files; temporary copies verified against Git blob hashes).
- [x] JavaScript syntax check of the shared plot initializer (`node --check`).
- [ ] PHP lint of the remaining changed PHP files.
- [ ] Targeted frontend functional tests (owner local environment).
- [ ] Verify guest access, active navigation, Login, chart rendering/fallback and responsive layout.
- [ ] Record verification results and close checklist.

### Verification log — 2026-12-08

Implementation commit: `41e511ccae1e61a1f6eb7881f5f7d3318d5c9f58`. Five hash-verified PHP files passed lint: `frontend/views/site/index.php`, `frontend/views/site/population.php`, `frontend/views/site/socioeconomic.php`, `frontend/views/site/_dashboard/_plot.php`, and `tests/frontend/functional/HomeCept.php`. The shared plot JavaScript passed syntax checking. No runtime assertions or browser checks were executed. Direct Git access from the verification environment failed with DNS resolution for github.com; the full checkout, installed vendor dependencies and dedicated test database are unavailable. Remaining checks stay open.
