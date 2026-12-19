# Project Console Extensions

This document describes console workflows that extend the base application without modifying its original console documentation or migration stream.

Use this file when the project needs additional console behavior that depends on the base application already being initialized. In particular, it documents the separate project migration stream, its execution order, verification workflow, and safe reset procedure.

The base console documentation remains in [`docs/console.md`](console.md). Base starter-kit migrations remain separate from project-specific migrations.

## Setup order

The base schema must exist before project-specific migrations are applied.

Use this order:

```bash
php console/yii app/setup
php console/yii project-migrate/up --interactive=0
php console/yii project-rbac-migrate/up --interactive=0
```

`app/setup` keeps its existing responsibilities, including generated keys, base database migrations, and RBAC migrations.

`project-migrate/up` applies the separate project migration stream under:

```text
common/migrations/project/db/
common/migrations/project/seed/
```

`project-rbac-migrate/up` applies project permissions from `common/migrations/project/rbac/` using its own history table.

The demographic event permissions grant administrator, manager and user roles access to the
generated move-in, move-out and birth index, view, create and update actions. Their scaffolds
still require further workflow revisions before operational use.

The project database migration stream uses its own migration history table and must not replace or rewrite the base migrations under `common/migrations/db/`.

## Base database migration workflow

Apply pending base database migrations:

```bash
php console/yii migrate/up
```

Revert the latest base database migration:

```bash
php console/yii migrate/down
```

When verifying a newly added reversible base migration during development, use:

```bash
php console/yii migrate/down
php console/yii migrate/up
```

Base database migrations live in:

```text
common/migrations/db/
```

and use the migration history table configured for the `migrate` controller.

## Project database migration workflow

Apply pending project migrations:

```bash
php console/yii project-migrate/up --interactive=0
```

Revert the latest project migration:

```bash
php console/yii project-migrate/down --interactive=0
```

Verify a newly added reversible project migration with:

```bash
php console/yii project-migrate/down --interactive=0
php console/yii project-migrate/up --interactive=0
```

To revert all project migrations while leaving the base migration stream intact:

```bash
php console/yii project-migrate/down all --interactive=0
php console/yii project-migrate/up --interactive=0
```

Do not use `project-migrate/fresh`. Yii's `fresh` action drops the database schema before reapplying only the selected migration stream, which would also remove base tables.

## Project reference seed data

Seed migrations are stored under `common/migrations/project/seed/`, with small reference datasets defined directly in PHP. `project-migrate/up` discovers schema and seed migrations through both configured paths and applies them in timestamp order using the same history table; the seed directory is not a separate migration stream. New schema migrations created by the default `project-migrate/create` command use the first configured path (`db/`). To create a seed migration, use `project-migrate/create NAME --migrationPath=@common/migrations/project/seed`. See [seed documentation](../common/migrations/project/seed/README.md) for dataset scope and rollback constraints.

## Optional dummy transaction migrations

Dummy migrations live under `common/migrations/project/dummy/`, separate from schema and reference seed paths. The `project-dummy-migrate` route uses its own prefixed history table (`{{%system_project_dummy_migration}}`) and is excluded from ordinary setup. This stream is intended for development and test only; always verify the actual database is disposable before invoking the route. No custom environment guard is enforced. Use the test console entry point for the dedicated test database.

After normal setup, explicitly apply or inspect the optional stream:

```bash
php console/yii project-dummy-migrate/up --interactive=0
php console/yii project-dummy-migrate/history
php console/yii project-dummy-migrate/new
```

After confirming the disposable target and reviewing dependencies, remove dummy data with:

```bash
php console/yii project-dummy-migrate/down all --interactive=0
```

Roll back dummy migrations before project schema/reference rollback. The controller preserves all native Yii migration actions and options and adds a guarded reset action. Never use project-dummy-migrate/fresh: it can drop the entire schema, not only dummy data. Do not override the configured path, history or DB connection in routine use. Each migration is atomic, but up/down across both migrations is not a single transaction. If an operation stops partway, inspect dummy history and resolve the reported dependency or prerequisite before retrying. The history table may be initialized even when no dataset migrations exist. See [dummy migration documentation](../common/migrations/project/dummy/README.md).

## Reset demographic transaction data

On a verified disposable development database, stop application writes and back up needed data. Run `php console/yii project-dummy-migrate/reset`, review database and row counts, then type `RESET <database-name>`. This permanently removes deceased, marriage, resident_disability, family_member, family and resident records (including soft-deleted/manual/imported data), and clears dummy migration entries except the base marker. It uses transactional DELETE with foreign keys enabled, requires interactive development/test mode and InnoDB, and preserves other tables, schema and auto-increment counters. No ordinary migration history is changed. Run `php console/yii project-dummy-migrate/up` to restore the synthetic baseline. Use `php tests/bin/yii project-dummy-migrate/reset` only when intentionally resetting a separate disposable test database. Do not run concurrently with application writes or imports.

## Project RBAC migration workflow

Apply after project database migrations:

```bash
php console/yii project-rbac-migrate/up --interactive=0
```

Verify rollback and reapply on a disposable database:

```bash
php console/yii project-rbac-migrate/down --interactive=0
php console/yii project-rbac-migrate/up --interactive=0
```

When reverting both project streams, revert project RBAC before project database migrations. Never use `project-rbac-migrate/fresh`.

## RBAC migration workflow (starter-kit)

Apply pending RBAC migrations:

```bash
php console/yii rbac-migrate/up --interactive=0
```

Revert the latest RBAC migration:

```bash
php console/yii rbac-migrate/down --interactive=0
```

To verify a newly added reversible RBAC migration during development:

```bash
php console/yii rbac-migrate/down --interactive=0
php console/yii rbac-migrate/up --interactive=0
```

To revert all RBAC migrations and rebuild them:

```bash
php console/yii rbac-migrate/down all --interactive=0
php console/yii rbac-migrate/up --interactive=0
```

RBAC migrations live in:

```text
common/migrations/rbac/
```

and use their own migration history table configured for the `rbac-migrate` controller.

## Destructive development reset

For a complete schema reset in a development or disposable database, rebuild the streams in dependency order:

```bash
php console/yii migrate/fresh --interactive=0
php console/yii rbac-migrate/up --interactive=0
php console/yii project-migrate/up --interactive=0
php console/yii project-rbac-migrate/up --interactive=0
```

This workflow is destructive. Do not run it against production data.

The order matters: base database migrations establish the required schema, RBAC migrations restore authorization data, project database migrations follow the base streams, and project RBAC migrations are applied last.

## Verification guidance

When adding or modifying migrations:

- keep existing base migrations unchanged unless a task explicitly requires otherwise;
- add project-specific schema changes under `common/migrations/project/db/`;
- verify reversible base migrations with `migrate/down` followed by `migrate/up`;
- verify reversible project migrations with `project-migrate/down` followed by `project-migrate/up`;
- verify reversible RBAC migrations with `rbac-migrate/down` followed by `rbac-migrate/up`;
- use `migrate/fresh` only when a destructive full development reset is intended;
- never use `project-migrate/fresh`, `project-rbac-migrate/fresh` or `project-dummy-migrate/fresh`;
- keep the four normal migration streams and the optional dummy stream separate and use `{{%table_name}}` with the configured `DB_TABLE_PREFIX`.

For general Yii2 console commands, continue to use [`docs/console.md`](console.md).

## Project code generation

The locally installed `console/modules/generator/` is excluded from Git and must be available separately. Its configuration selects project tables; Gii reads their columns and relations from the configured database. The module adaptation has not yet been verified end to end.

Preview with `php console/yii generator/model religion --dry-run --show-code` or `php console/yii generator/crud-reference --dry-run --show-code`. Review base-model diffs before a separate interactive write confirmation. Existing extended models, queries, searches, and customized CRUD files must not be overwritten. Transaction scaffolds are not complete master-detail workflows and must be reviewed and adapted before use. See the local `console/modules/generator/README.md` for prerequisites and commands.
