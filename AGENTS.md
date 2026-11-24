# AGENTS.md — Repository Instructions

**Role: HOW TO WORK.** This document guides coding agents working on the `yii2-demographic` repository. It defines repository-specific instructions, architecture boundaries, workflow expectations, and verification requirements. It does not replace project documentation, functional specifications, or software-design references, and it must not describe unimplemented features as current behavior.

## Read first

Before changing code:

- Read this `AGENTS.md`.
- Read the relevant project documentation, especially `README.md` and related files under `docs/`.
- Read `docs/console_demographic.md` before changing database provisioning, application migrations, or RBAC migrations.
- Read `.agents/se_principle.md` when making design, abstraction, architecture, or refactoring decisions.
- Inspect the existing implementation, dependencies, migrations, and tests related to the task.
- Prefer the existing Yii2 conventions and project structure over introducing new patterns.

`.agents/se_principle.md` contains the repository's software-engineering principles, including how SOLID is balanced with DRY, KISS, YAGNI, and Yii2 MVC. This file does not duplicate those principles; it defines how agents must work in this repository.

## Repository workflow

- Work only on the `dev` branch unless explicitly instructed otherwise.
- Verify the target branch before making changes.
- Preserve existing behavior and starter-kit structure unless the requested task requires modification.
- Prefer small, focused, reversible changes over broad refactors.
- Do not modify unrelated files.
- Preserve existing uncommitted or remote work.
- Complete and verify one logical change before proceeding to the next.
- Review the diff before committing.
- Stage and commit only files related to the current logical change.
- Use clear, descriptive commit messages in English.
- Do not amend, squash, rewrite, or force-push existing commits without explicit authorization.
- Push only to the `dev` branch and only when explicitly requested.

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

## Database provisioning and migrations

Database creation and schema migration are intentionally separate responsibilities.

- Create the configured application database explicitly with:

  ```bash
  php console/yii db/create demographic
  ```

- `db/create demographic` is responsible only for ensuring that the database named by `DB_DSN` exists.
- Do not move database creation into `app/setup`.
- `app/setup` remains responsible for the existing application setup flow, including writable/executable paths, generated keys, database migrations, and RBAC migrations.
- Existing starter-kit migrations in `common/migrations/db/` and `common/migrations/rbac/` must be preserved unless a task explicitly requires otherwise.
- Do not rewrite historical migrations merely to introduce demographic functionality.
- Demographic-specific schema changes must be introduced as new migrations.
- Use Yii2 migration APIs for table, index, and foreign-key changes rather than maintaining a separate schema implementation.
- Keep migration changes incremental and reversible when practical.
- Follow `docs/console_demographic.md` for project-specific migration verification and destructive development reset workflows.
- The test database remains a separate target configured through `TEST_DB_*` values.

## Testing and verification

- Start with the smallest relevant test or command.
- Verify that existing behavior remains intact.
- Do not remove or weaken tests merely to make an implementation pass.
- Use the existing Codeception suites and Yii console commands.
- For console or database-related changes, verify command bootstrap first with commands such as:

  ```bash
  php console/yii help
  php console/yii help db
  ```

- Run broader checks when the scope of the change warrants them.
- If verification cannot be completed, state the limitation clearly.
- Review the final diff for unintended changes before committing.

## Documentation

- Keep `README.md` focused on project usage and developer onboarding.
- Keep this `AGENTS.md` focused on repository instructions for coding agents.
- Keep software-design principles in `.agents/se_principle.md`.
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
