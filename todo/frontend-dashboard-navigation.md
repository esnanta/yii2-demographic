# Public demographic navigation

Approved scope: split the public dashboard into three peer pages, preserving existing aggregate statistics and keeping Login last. No database or backend changes.

## Batch 1 — Plan
- [x] Confirm `dev` and agree on the page split.
- [x] Document scope and checklist.

## Batch 2 — Implementation
- [ ] Dashboard: summary and event trends.
- [ ] Population: population structure and family composition.
- [ ] Socioeconomic: distribution and resident characteristics.
- [ ] Reuse chart initialization and existing partials.
- [ ] Add peer navigation, active states and translations; keep Login last.
- [ ] Update public dashboard documentation and relevant tests.
- [ ] Review implementation diff.

## Batch 3 — Verification
- [ ] PHP lint and targeted frontend tests (owner local environment).
- [ ] Verify guest access, active navigation, Login, chart rendering/fallback and responsive layout.
- [ ] Record verification results and close checklist.
