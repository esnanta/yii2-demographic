# TODO — Reusable Console Gii Generator

**Role: WHAT TO IMPLEMENT.** See [execution prompt](generator.prompt.md).

Status: Phase 3 general-purpose generation implemented and statically reviewed. Owner verification pending.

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

Local audit on `dev` at `2800642`:

- Changes since the remote baseline affect repository instructions and planning documents. The checkout had ten unrelated staged deletions under `todo/`, some referenced by the repository instructions. They were preserved. No nested instructions apply in `console/` or `todo/`. The test directory has its own instructions.
- Composer locks Yii 2.0.55 and Gii 2.2.7. The model adapter uses Gii's configured connection (`db` by default), native schema metadata and relation generation. Selection still depends on configured logical table groups, strips the configured prefix from explicit names, and filters relation targets to configured model names plus `User`. Its rule adaptation depends on Gii's emitted PHP format. Discovery must account for schema-qualified tables, prefix handling, infrastructure exclusions and relation naming.
- The current schema gate requires a single non-null `id` key, normally an auto-incrementing integer-family key, with a configured fixed-length string exception. It also requires the audit columns with their expected nullability, a non-null 36-character UUID, and non-null soft-delete and integer version columns with zero-equivalent defaults. Generated models use the shared ActiveRecord, query, audit and UUID foundation. CRUD adds the shared controller, RBAC and expected-version handling. Views use Bootstrap 4 and project widgets, with Select2 when needed. Preserve these contracts for demographic resources and verify any broader schema support separately.
- The foundation command reads the existing shared files. The writer checks checkout-relative paths, rejects symlinks and checks preview contents before publishing each file. It writes files individually. The controller requires a terminal and category confirmations for writes, allows reviewed base-model replacement, and rejects CRUD overwrite options before rendering. Preserve dry-run behavior, application-owned files and the existing route and option surface, including the grouped and transaction commands, until any compatibility change is approved.
- Phase 1 must update the module loader and the config path in `ConsoleModuleGeneratorDefaultsTest` because the old existence check would silently skip coverage after the move. The module README also names the settings path. Production callers use `Module::projectConfig()`. Separate legacy tests and backend web registration reference the retired `console/components/generator/` tree. Those references are outside the relocation scope. The legacy tests do not verify this module.
- Safe defaults for later phases are explicit eligible-table selection, dry-run previews for batches, infrastructure exclusions, dedicated confirmation for schema-owned base replacement and create-only handling for application-owned output. Physical schema, emitted previews and runtime behavior remain pending owner verification. The audit found no material scope change.

Checklist:
- [x] Verify remote dev and inspect relevant configuration, controller, model/CRUD adapters, reference templates and repository instructions.
- [x] Before implementation, verify current dev, working tree and relevant nested instructions; reconcile any changes since this baseline.
- [x] Inspect remaining writer, foundation, templates, dependency versions, tests and references; identify all assumptions and command compatibility risks.
- [x] Confirm supported schema and persistence contracts, safe defaults and exclusions; report any material scope changes for owner approval.

Acceptance: dependencies and risks are identified before changing behavior; no speculative rewrite.

## Phase 1 — Configuration relocation

Affected: module config, Module.php, existing configuration consumers; console registration only if necessary.

- [x] Move generator settings to `console/modules/generator/config/generator.php` and update the loader and consumers.
- [x] Remove the obsolete external configuration after checking references; avoid duplicate configuration sources.
- [x] Preserve console route registrations and action options and leave backend web configuration untouched. Owner console checks matched the baseline.
- [x] Review the focused diff.

Static review confirmed a byte-for-byte move and updated paths in the loader, defaults test and module README. Remaining references to the old settings path are historical.

Acceptance: module owns its settings; console registration remains application-level; no behavior change from relocation alone.

## Phase 2 — Database-driven discovery

Affected: model Generator, GeneratorController, module config and relevant orchestration.

- [x] Discover tables using the configured Yii DB schema and native Gii; obtain column metadata, keys, defaults, constraints and relations from the live schema.
- [x] Respect configured connection, table prefixes and schema naming; validate explicit table selections.
- [x] Make model-list discover newly created eligible tables without a configuration edit.
- [x] Remove mandatory business groups and hardcoded inclusion lists from model and search discovery. Keep configurable infrastructure exclusions.
- [x] Require explicit table selections for ungrouped model and search batches and transaction CRUD. Preserve routes and document optional groups and batch behavior.
- [x] Review the focused diff.

Static review complete. Discovery uses the current or default schema and the existing demographic persistence contract. Selection accepts logical names, physical names and qualified names available from Yii schema metadata, and rejects missing, incompatible, excluded or ambiguous names. Reference CRUD retains its scoped defaults until Phase 3. Owner verification confirmed new-table discovery, prefix handling and previews.

Acceptance: ordinary model generation works from an existing eligible database table without a project schema class or table allowlist; excluded tables and invalid selections are handled safely.

## Phase 3 — General-purpose generation

Affected: model/CRUD adapters, ReferenceCrudGenerator, BaseGenerator, GeneratedFiles, relevant templates/config and controller.

- [x] Separate reusable orchestration from demographic-specific assumptions; use native Gii for schema inspection, validation, relations, formatting and rendering wherever possible.
- [x] Support ordinary integer and text CRUD route keys, including composite keys, safe form attributes and configured output namespaces. Reject unsupported keys and unresolved model dependencies.
- [x] Make audit, UUID, soft delete and optimistic locking conditional on the supported demographic model/schema contract. Preserve the existing demographic templates' versioned mutation behavior.
- [x] Remove ordinary CRUD dependencies on title/description-only fields, business groups, specific model names and grid profiles. Scope legacy reference defaults to the reference command.
- [x] Preserve field typing, date ranges, i18n, validation, RBAC and applicable expected-version handling. Ordinary relation widgets require explicit settings and a permission. Scaffolds grant no permissions.
- [x] Preserve dry runs, show-code, interactive confirmations and create-only application files. Require generated ownership and the dedicated confirmation for schema-base replacement. Reject noninteractive writes.
- [x] Review the focused diff.

Static review covered both persistence paths and the create-only CRUD file plan. Added targeted writer tests for schema-base ownership and suppression of partial CRUD writes. Ordinary CRUD requires an installed ActiveRecord model for the selected table. Keyless tables and unsupported route keys or custom optimistic-lock contracts are rejected. Binary and JSON columns require a CRUD exclusion or custom handling. No application files were generated. Owner runtime verification remains pending.

The demographic schema checks, foundation classes and version settings are supplied by the optional module persistence contract. The reusable CRUD adapter reads that contract and derives its version input from the configured lock attribute.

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

Phase 0 baseline reported by the owner:

- `php console/yii help` bootstrapped Yii 2.0.55 and listed both generator routes.
- `generator/model-list` listed 10 reference and 11 transaction tables from the existing configuration.
- `generator/model resident --dry-run --show-code` reported the foundation and Resident base model as unchanged and the extended model and query as preserved.
- `generator/crud-reference --dry-run` reported 48 preserved files across six reference resources. The supplied output records the preview decisions. Exit codes and a before-and-after filesystem comparison were not supplied.

Phase 1 verification reported by the owner:

- PHP lint passed for the relocated settings file, module loader and defaults test.
- Console help and the Resident model and reference CRUD dry-run output matched the Phase 0 baseline. Both route forms of `model-list` returned the same 10 reference and 11 transaction tables. The reference CRUD preview continued to report all 48 files as preserved.
- `ConsoleModuleGeneratorDefaultsTest` passed with 2 tests and 12 assertions, confirming the relocated path did not cause the suite to skip.

The owner runs all PHP lint, generator commands (including dry runs), database checks, automated tests and visual checks locally. The agent performs static source/diff review only, provides concise commands relevant to each phase, and does not set up a test environment or execute tests. Reuse existing coverage; no new testing infrastructure without approval. Follow applicable repository testing instructions when proposing regression coverage.

Phase 2 verification reported by the owner:

- PHP lint passed for all four changed PHP files. Console help bootstrapped Yii 2.0.55. The discovery list showed all 21 existing demographic tables and omitted `user`.
- The Resident model preview reported the foundation and base model as unchanged and the extended model and query as preserved. The search batch reported both searches as preserved. Reference CRUD reported 48 preserved files and Resident transaction CRUD reported eight preserved files.
- Selecting `user` and invoking `model-all` without a selection produced the expected rejection messages. The transcript did not include exit codes.
- The initial sample, created with `CREATE TABLE generator_discovery_sample LIKE t_religion`, was omitted from the list and rejected on selection because its physical name lacked the configured `t_` prefix.
- After the owner created `t_generator_discovery_sample`, `model-list` showed `generator_discovery_sample` without a configuration change. Dry runs using the logical and physical names produced identical previews. Each planned three new files (base model, extended model and query) and emitted `{{%generator_discovery_sample}}` as the table name.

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
