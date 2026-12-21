# TODO — Reusable Console Gii Generator

**Role: WHAT TO IMPLEMENT.** See [execution prompt](generator.prompt.md).

Status: planning approved; implementation and owner runtime verification pending.

## Objective and boundaries

Improve the existing console generator into a reusable, database-driven extension of native Yii2 Gii. Extend, do not reinvent; align existing templates, do not replace them wholesale. Use Yii2 conventions, KISS, DRY and YAGNI.

- Work only on `dev`; follow [AGENTS.md](../AGENTS.md) and [software design principles](../.agents/se_principle.md). Preserve existing local/remote work. Implement focused, independently reviewable phases under the repository approval and commit rules.
- Generator-specific configuration belongs in `console/modules/generator/`; application registration remains in `console/config/console.php`.
- Console only. Do not modify `backend/config/web.php` or starter-kit Gii registration/templates.
- Database schema is the source of truth; do not depend on project schema classes, migration definitions, hardcoded domain tables, business groups or model-specific grid profiles for ordinary generation.
- Generate scaffolding, not business workflows. Customize generated application files manually. No schema changes, migrations, wholesale regeneration, or unrelated refactoring.
- Preserve demographic persistence, authorization and existing application-owned code; generalizing the generator must not weaken existing contracts.

## Phase 0 — Static audit and dependency inventory

Remote baseline inspected: `a08ac5addc679c19a28a7c61a65b053161a987a2` (dev). Local checkout, installed dependencies and physical database are not accessible via the GitHub connection.

Confirmed findings at this revision:

- `console/config/generator.php` contains explicit demographic table groups, reference field restrictions, grid profiles and per-model CRUD metadata. `Module::projectConfig()` loads it from outside the module.
- Both model and CRUD generators extend native Gii. The model adapter already reads table schemas but restricts selection to configured groups and requires a specific id/audit/UUID/soft-delete/version contract.
- `ReferenceCrudGenerator` supplies project-specific settings and restricts reference CRUD to configured fields. Transaction generation uses metadata and grid profiles.
- `getGridColumnNames()` falls back to all eligible columns when no model profile exists; reference CRUD explicitly uses title. The empty transaction profile map therefore does not limit the grid.
- The backend reference index template activates the first five columns and comments out remaining columns; its table styling uses fixed layout, full width and wrapping. Enhanced index uses a responsive scrolling wrapper and nowrap action cells.
- Console routes are registered in `console/config/console.php`. The controller already rejects CRUD overwrite flags and noninteractive writes. Preserve these protections.
- Generator README incorrectly describes tracked files as ignored. Root README links to the old generator path. Backend web registration also references the old path, but is explicitly excluded from this task.
- The owner mentioned another configuration using ReferenceSchema and ApplicantSchema; those definitions are not in the inspected generator configuration. Treat them as an example of a dependency to avoid, not a verified finding in this branch.

Checklist:
- [x] Verify remote dev and inspect relevant configuration, controller, model/CRUD adapters, reference templates and repository instructions.
- [ ] Before implementation, verify current dev, working tree and relevant nested instructions; reconcile any changes since this baseline.
- [ ] Inspect remaining writer, foundation, templates, dependency versions, tests and references; identify all assumptions and command compatibility risks.
- [ ] Confirm supported schema and persistence contracts, safe defaults and exclusions; report any material scope changes for owner approval.

Acceptance: dependencies and risks are identified before changing behavior; no speculative rewrite.

## Phase 1 — Configuration relocation

Affected: module config, Module.php, existing configuration consumers; console registration only if necessary.

- [ ] Move generator settings to `console/modules/generator/config/generator.php` and update the loader and consumers.
- [ ] Remove the obsolete external configuration after checking references; avoid duplicate configuration sources.
- [ ] Keep existing console routes and options operational; leave backend web configuration untouched.
- [ ] Review the focused diff.

Acceptance: module owns its settings; console registration remains application-level; no behavior change from relocation alone.

## Phase 2 — Database-driven discovery

Affected: model Generator, GeneratorController, module config and relevant orchestration.

- [ ] Discover tables using the configured Yii DB schema and native Gii; obtain column metadata, keys, defaults, constraints and relations from the live schema.
- [ ] Respect configured connection, table prefixes and schema naming; validate explicit table selections.
- [ ] Make model-list discover newly created eligible tables without a configuration edit.
- [ ] Remove mandatory business groups and hardcoded inclusion lists; retain only useful generic behavior settings and minimal configurable exclusions for infrastructure tables.
- [ ] Define safe explicit selection and batch preview behavior; do not silently generate infrastructure or unrelated files. Preserve existing commands where feasible; document approved changes to domain-specific commands.
- [ ] Review the focused diff.

Acceptance: ordinary model generation works from an existing eligible database table without a project schema class or table allowlist; excluded tables and invalid selections are handled safely.

## Phase 3 — General-purpose generation

Affected: model/CRUD adapters, ReferenceCrudGenerator, BaseGenerator, GeneratedFiles, relevant templates/config and controller.

- [ ] Separate reusable orchestration from demographic-specific assumptions; use native Gii for schema inspection, validation, relations, formatting and rendering wherever possible.
- [ ] Evaluate primary key naming/type (including composite keys), safe attributes, output namespaces, base classes and dependency requirements; support native capabilities where practical and reject unsupported cases clearly.
- [ ] Make audit, UUID, soft delete and optimistic locking conditional on an explicitly supported model/schema contract rather than universal prerequisites. Preserve existing demographic behavior and fail safely on incompatible contracts.
- [ ] Remove ordinary CRUD dependencies on title/description-only fields, business groups, specific model names and grid profiles. Keep specialized workflows in application-owned files.
- [ ] Preserve useful generic relation widgets, field typing, date ranges, i18n, validation, RBAC and expected-version handling where applicable; do not infer business permissions or weaken security.
- [ ] Preserve dry-run and show-code, explicit interactive confirmations and safe write planning. Never overwrite existing extended/query/search models, controllers or views. Schema-owned base replacement requires the existing dedicated confirmation and owner review. No noninteractive writes.
- [ ] Review the focused diff; avoid parallel frameworks or unnecessary abstraction layers.

Acceptance: engine can be reused on other Yii2 projects with ordinary configuration rather than source edits; existing demographic contracts remain intact; no application files regenerated in this task.

## Phase 4 — CRUD template standardization

Affected: module CRUD templates and generator column/filter helpers. Reference: `backend/views/_gii/templates/` (read-only).

- [ ] Align index, detail, form, search, create and update with existing Bootstrap 4 card, breadcrumbs, buttons, ActionColumn, pagination and summary conventions; preserve useful enhancements.
- [ ] Use simple schema-column iteration with a counter and native column formatting. Exclude inappropriate internal columns before counting; activate at most five eligible data columns by default, excluding serial/action columns. Additional eligible columns may be commented out safely, including multi-line definitions. No per-model grid profiles or ranking algorithms.
- [ ] Ensure active grid/filter/relation helpers agree with the actual emitted columns; keep remaining fields accessible through appropriate detail/search/form views. Manual customization handles special requirements.
- [ ] Prefer vertical growth: full-width fixed-layout tables, text-wrap/text-break, wrapping action controls and filters. Review nowrap, minimum widths and responsive wrappers; horizontal scrolling must not be the default solution. Apply to GridView, DetailView and generated table layouts.
- [ ] Preserve output escaping, safe editable fields, hidden expected versions, authorization and POST/CSRF protections where applicable.
- [ ] Review the focused diff without regenerating existing application files.

Acceptance: standard generated index is concise; long content wraps and increases row height instead of widening the page; standard CRUD layout matches the reference while retaining generic enhancements.

## Phase 5 — Documentation

Affected: module README and directly related stale documentation links only.

- [ ] Write a short English README in execution order: requirements, console registration if needed, module configuration, prepared database, commands, preview, interactive generation, manual customization and safety restrictions.
- [ ] Remove inaccurate Git-ignore statement and correct directly related stale generator documentation links.
- [ ] Document actual supported commands and options, generic reuse and exclusions; do not document hypothetical features or web configuration.
- [ ] Review documentation against implemented behavior.

Acceptance: a developer can follow the README without guessing paths or commands.

## Phase 6 — Static closeout

- [ ] Review the complete scoped diff and remaining references; confirm no unrelated changes, schema modifications, backend web configuration changes or generated application files.
- [ ] Record implementation status, limitations, owner verification commands and reported outcomes separately.
- [ ] Resolve defects reported by the owner in focused changes; do not mark runtime checks complete until owner reports results.
- [ ] Summarize final commits and remaining limitations.

## Owner verification (not executed by coding agent)

The owner runs all PHP lint, generator commands (including dry runs), database checks, automated tests and visual checks locally. The agent performs static source/diff review only, provides concise commands relevant to each phase, and does not set up a test environment or execute tests. Reuse existing coverage; no new testing infrastructure without approval. Follow applicable repository testing instructions when proposing regression coverage.

Synchronize separately:

```bash
git pull --ff-only origin dev
```

Illustrative existing commands, to be checked against the implemented interface before reporting each phase:

```bash
php console/yii help
php console/yii generator/model-list
php console/yii generator/model resident --dry-run
php console/yii generator/model resident --dry-run --show-code
php console/yii generator/crud-reference --dry-run --show-code
```

- [ ] Owner: lint changed PHP files and verify console bootstrap.
- [ ] Owner: verify configured development database, prefix, discovery of a newly added eligible table, exclusions and invalid selections.
- [ ] Owner: review model/search/CRUD previews for ordinary and supported persistence contracts, and confirm dry runs do not write.
- [ ] Owner: verify protected files and noninteractive writes remain protected in a safe development checkout.
- [ ] Owner: inspect generated output on a safe sample, including narrow screens and long text, maximum five active data columns, filters and version/authorization behavior.
- [ ] Owner: run relevant existing regression tests if needed and report actual results.

## Workflow and completion

Implement one approved phase at a time. Review source and diff, update only completed implementation checkboxes, commit focused changes under repository rules, and provide owner verification commands without executing them. Record runtime status as pending until reported; do not imply static review proves runtime behavior. Stop at the phase boundary. Completion requires all approved implementation items and static review, with owner verification status and outstanding risks explicitly recorded.
