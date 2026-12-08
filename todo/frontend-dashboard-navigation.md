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
- [ ] PHP lint and targeted frontend tests (owner local environment).
- [ ] Verify guest access, active navigation, Login, chart rendering/fallback and responsive layout.
- [ ] Record verification results and close checklist.
