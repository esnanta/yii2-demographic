# AGENTS.md — Repository Instructions

**Role: HOW TO WORK.** This document guides coding agents working in this Yii2-based repository. Prefer reusable engineering and framework conventions; keep project-specific requirements in the relevant project documentation. It defines repository-specific instructions, architecture boundaries, workflow expectations, and verification requirements. It does not replace project documentation, functional specifications, or software-design references, and it must not describe unimplemented features as current behavior.

## Read first

Before changing code:

- Read this `AGENTS.md` and any applicable nested `AGENTS.md` before working in a subdirectory. Read `tests/AGENTS.md` for agent-specific testing instructions.
- Read the relevant project documentation, especially `README.md` and related files under `docs/`.
- Read `docs/console_project.md` before changing starter-kit, project, or RBAC migrations.
- Read `.agents/se_principle.md` when making design, abstraction, architecture, or refactoring decisions.
- Inspect the existing implementation, dependencies, migrations, and tests related to the task.
- Prefer the existing Yii2 conventions and project structure over introducing new patterns.

`.agents/se_principle.md` contains the repository's software-engineering principles, including how SOLID is balanced with DRY, KISS, YAGNI, and Yii2 MVC. This file does not duplicate those principles; it defines how agents must work in this repository.

## Repository workflow

- Work only on the `dev` branch unless explicitly instructed otherwise.
- Verify the target branch before making changes.
- Preserve existing behavior, starter-kit scripts, bootstrap, configuration hierarchy, and framework conventions. Prefer existing extension points and narrowly scoped configuration over modifying inherited code. Change inherited scripts only when necessary to satisfy a verified requirement or fix a demonstrated defect; explain why less invasive alternatives are insufficient and add regression coverage where practical.
- Prefer small, focused, reversible changes over broad refactors.
- Do not modify unrelated files.
- Preserve existing uncommitted or remote work.
- Prefer coherent implementation batches; split a batch into smaller stages only when its scope or risk warrants it. Keep commits small, focused and independently reviewable.
- Complete and verify each logical change within the batch before proceeding to the next batch.
- Review the diff before committing.
- Stage and commit only files related to the current logical change.
- Use clear, descriptive commit messages in English.
- Do not amend, squash, rewrite, or force-push existing commits without explicit authorization.
- Before changing files or creating commits, inspect the relevant implementation and present a proposed change to the owner: scope, affected files, rationale, risks, and verification plan. Wait for the owner's approval before implementation.
- Approval of the proposed change authorizes implementation and review within the approved scope only. An explicit instruction to make a specific change also authorizes that change.
- Do not create commits or push changes unless explicitly instructed by the repository owner. Approval to implement does not imply approval to commit or push; authorization to commit alone does not authorize a push.
- Keep completed changes uncommitted for owner review unless explicitly instructed to commit. Where an operation combines committing and pushing, explicit authorization for both is required.
- If the required scope materially changes, explain the new proposal and obtain approval before implementing it.
- Push only explicitly authorized changes to `dev`, using a non-force fast-forward update. If verification is blocked by the environment, disclose the limitation and provide the owner with the required verification commands.
- After pushing, verify the remote branch HEAD and provide a local synchronization command before the grouped test commands. Do not assume the owner's checkout is already synchronized.

## Core architecture

- This is a Yii2 advanced-style multi-application repository.
- Application-specific code lives in `frontend/`, `backend/`, `api/`, and `console/`.
- Shared domain and infrastructure code belongs in `common/`.
- File-serving and storage-related runtime code lives in `storage/`.
- Respect the existing Yii2 bootstrap and configuration hierarchy.
- Environment configuration comes from `.env` through the existing Yii2 environment helpers. Prefer `env()` over direct `getenv()` calls in application code.
- Do not introduce parallel configuration mechanisms when the existing Yii2 configuration system is sufficient.

## MVC boundaries

Follow Yii2 MVC conventions and the detailed design guidance in `.agents/se_principle.md`.

### Models

- Canonical cross-application ActiveRecord domain models belong in `common/models/`.
- Keep shared domain rules, validation, relations, query behavior, and entity-owned domain operations close to the canonical model.
- **"Fat Models" does not mean that all logic belongs in ActiveRecord.**
- Do not turn ActiveRecord into a dumping ground for unrelated orchestration, external integrations, infrastructure concerns, or large cross-model workflows.
- Use an appropriate service or Yii component when the responsibility does not naturally belong to one model.
- Search models, form models, API resources, and presentation helpers may adapt canonical models for their application-specific purpose, but must not duplicate the full domain implementation.
- Check existing relations, validators, behaviors, events, query classes, and components before adding duplicate logic.

### Controllers

- Emit user-facing success notifications through the shared controller helper only after successful persistence, transaction completion and expected-version checks. Preserve failure responses and specialized workflow messages; do not emit success for GET forms, rejected requests or rollbacks.

- Keep controllers focused on request/command orchestration.
- Controllers should receive input, load or construct models, invoke model/service/component behavior, and return the appropriate response.
- Keep substantial reusable business rules out of controllers.
- Do not create unnecessary services merely to make controllers artificially small.

### Views

- Keep views presentation-focused.
- Do not perform application database queries in views.
- Do not mutate domain state in views.
- Do not implement business rules or request orchestration in views.
- Prepare required data before rendering.

### Services and components

- Add a service or Yii component only when a responsibility clearly does not belong to one model or controller.
- Typical examples include cross-model orchestration, external-system integration, and substantial reusable operations.
- Do not introduce a generic service or repository layer by default.
- When deciding whether an abstraction is justified, follow `.agents/se_principle.md`.

## Database and migration streams

Keep the four starter-kit and project database/RBAC migration streams separate.

- Run the starter-kit setup first:

  ```bash
  php console/yii app/setup
  ```

- Apply project-specific migrations afterward:

  ```bash
  php console/yii project-migrate/up --interactive=0
  php console/yii project-rbac-migrate/up --interactive=0
  ```

- `app/setup` remains responsible for the existing starter-kit setup flow, including writable/executable paths, generated keys, database migrations, and RBAC migrations.
- Starter-kit database migrations remain under `common/migrations/db/`.
- Starter-kit RBAC migrations remain under `common/migrations/rbac/`.
- Project database schema migrations belong under `common/migrations/project/db/`; seed migrations belong under `common/migrations/project/seed/`. Both use `project-migrate` and share the existing project database history. Keep small seed datasets directly in PHP migrations.
- Project RBAC migrations belong under `common/migrations/project/rbac/` and use `project-rbac-migrate` (independent project RBAC history).
- Never mix schema changes and permission changes in the same migration.
- Database migrations extend `yii\db\Migration`, use `safeUp()`/`safeDown()`, Yii schema builders, and reverse dependency order on rollback.
- Use `{{%table_name}}` for all table references, including foreign-key targets and migration history tables. The connection resolves the prefix through `env('DB_TABLE_PREFIX')` from `.env`; never hardcode a physical prefix or concatenate it manually.
- For domain tables with shared audit and soft-delete columns, use a local `auditColumns()` helper when appropriate, following [the yii2-news database reference](https://github.com/esnanta/yii2-news/blob/main/common/migrations/db/m260420_100000_create_news_domain_tables.php). Do not add those columns to unrelated junction tables automatically.
- RBAC migrations extend `common\rbac\Migration`, use `up()`/`down()` and `$this->auth` (configured `authManager`), not direct SQL against RBAC tables. Follow [the yii2-news RBAC reference](https://github.com/esnanta/yii2-news/blob/main/common/migrations/rbac/m260406_090000_init_content_menu_permissions.php).
- Define project permissions using `module.action`, group modules and action sets, check existing permissions and role-child relationships before adding them, and invalidate the auth cache. Resolve roles through `User::ROLE_*`; fail explicitly if required roles are absent. Grant only permissions required by the project; rollback must not remove unrelated permissions or inherited starter-kit roles.
- Do not rewrite historical starter-kit migrations merely to introduce project functionality.
- Use Yii2 migration APIs for table, index, and foreign-key changes.
- Keep migrations incremental and reversible when practical.
- Never use `project-migrate/fresh` or `project-rbac-migrate/fresh`; it would drop the full schema before applying only project migrations.
- For a destructive development reset, follow `docs/console_project.md` and rebuild in this order: `migrate/fresh`, `rbac-migrate/up`, then `project-migrate/up`, then `project-rbac-migrate/up`.
- The test database remains a separate target configured through `TEST_DB_*` values.

## Project optimistic locking

- All demographic domain tables, including project reference and junction tables, must have a non-null integer `verlock` column with database default 0. Apply this only to project domain tables; do not modify starter-kit, RBAC, migration-history or infrastructure tables.
- Use native Yii2 optimistic locking in the shared demographic model contract; do not add Mootensai dependencies. Treat the submitted version as an expected version, not a user-editable business attribute. Reject missing or malformed versions for versioned HTTP mutations and preserve the original expected version until final persistence. Do not silently replace it with a newly loaded version or automatically retry a stale submission.
- Treat verlock and audit metadata as persistence responsibilities, not business logic. Prefer native instance persistence and existing model extension points; direct writes are permitted when necessary, with explicit atomic version predicate/increment and audit handling. Do not globally override updateAll or introduce duplicate locking behavior. Keep tested persistence implementations intact unless a demonstrated need justifies refactoring.
- Preserve transaction boundaries, locked-state domain validation, history protection, audit and status synchronization. Audit all project write paths, including soft delete/restore, conditional/bulk updates and derived state writes, so successful changes invalidate earlier versions and failed transactions restore both database and object state.
- Keep `verlock` out of normal editable fields, search filters and business displays; render it explicitly as a hidden expected-version field where required. Preserve RBAC, CSRF and input validation. Handle stale conflicts without exposing internal exceptions.
- Update the console project `_gii` generator before previewing regeneration. Regenerate only schema base models after owner review; never overwrite existing extended models, query classes, controllers, views or search models for this revision. Adapt existing files in place, preserving custom behavior. Starter-kit Gii remains unchanged.
- Generated base models are schema-owned; extended models, query classes, search models, controllers and views are application-owned. Console model commands may regenerate base models after a dedicated confirmation and create missing extended, query and search files under separate confirmations. Create missing CRUD files individually and skip existing application-owned files by default. Explicit `--force` may overwrite generated MVC targets after interactive confirmation. Base-model ownership protections still apply. The legacy `--overwrite` and `--overwrite-views` options are rejected. Dry runs never write; noninteractive writes are rejected. Review each generated diff before committing.
- Follow [the verlock revision checklist](todo/verlock.md) for project-specific scope and progress. Planned behavior is not implemented until verified.

## Testing and verification

- Follow `tests/AGENTS.md` for testing instructions, `.agents/testing_principles.md` for testing design decisions, and `tests/README.md` for runnable commands.
- Runtime verification is performed locally by the repository owner. Provide runnable commands and record the owner's reported results; do not claim unexecuted tests passed.
- Start with the smallest relevant test or command.
- Verify that existing behavior remains intact.
- Do not remove or weaken tests merely to make an implementation pass.
- Use the existing Codeception suites and Yii console commands.
- Run Codeception functional tests with explicit PHP CLI output buffering: `php -d output_buffering=65536 vendor/bin/codecept run -c tests/backend functional` (use the corresponding application suite as needed). PHP CLI defaults to disabled output buffering regardless of `php.ini`; the explicit option avoids session header errors. Do not change global PHP configuration, add shell aliases, or modify application/vendor session behavior solely for this purpose.
- For console or database-related changes, verify command bootstrap first with commands such as:

  ```bash
  php console/yii help
  php console/yii help project-migrate
  php console/yii help project-rbac-migrate
  ```

- Use targeted lint and tests relevant to the current batch. Defer full regression testing to final implementation closeout.
- If verification cannot be completed, state the limitation clearly.
- Always present `git pull --ff-only origin dev` in its own shell code block, separate from verification, migration and testing commands. Present all verification commands relevant to the current batch together in one copyable shell code block in execution order: PHP lint, migration when applicable, and targeted tests. Include full regression commands in the final closeout batch only. Keep lint commands compact, one command per line without blank lines between lint commands; combine with related execution commands when practical. Keep destructive operations separately gated by confirmed database targets. Keep the explicit PHP CLI buffering option for functional tests.
- Review the final diff for unintended changes before committing.

## Documentation

- Keep `README.md` focused on project usage and developer onboarding.
- Keep this `AGENTS.md` focused on general repository instructions for coding agents, reusable across similar Yii2 projects. Retain local architecture and safety constraints where needed.
- Keep agent-specific testing instructions in `tests/AGENTS.md`, testing principles in `.agents/testing_principles.md`, and developer-facing testing workflows in `tests/README.md`. Keep domain requirements and roadmap progress in project-specific documentation.
- Keep software-design principles in `.agents/se_principle.md`.
- Keep implementation plans, checklists, progress records, and corresponding execution prompts under `todo/`, following [todo/README.md](todo/README.md).
- Update documentation when behavior, configuration, commands, installation flow, or architecture changes.
- Do not document planned or hypothetical functionality as if it already exists.
- Avoid duplicating the same guidance across multiple documents when a clear reference is sufficient.

## Code and commit quality

- Use English for source code, comments, docblocks, tests, and commit messages.
- Follow the existing naming conventions and directory structure.
- Prefer readable code and framework-native solutions.
- Avoid unrelated refactors.
- Keep changes traceable, testable, and reversible.
- Apply the software-engineering principles in `.agents/se_principle.md` when choosing between competing designs.

## Core rule

Work conservatively within the existing Yii2 architecture: understand first, make the smallest necessary change, verify it, and keep design rationale in the appropriate reference document rather than mixing it into repository instructions.
