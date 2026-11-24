# Demographic Console Commands

This document extends [`docs/console.md`](console.md) with console workflows specific to the `yii2-demographic` project.

The base console documentation remains unchanged. Use this file for project-specific migration workflow, verification, and destructive development reset procedures.

## Setup order

The starter-kit schema must exist before project-specific migrations are applied.

Use this order:

```bash
php console/yii app/setup
php console/yii project-migrate/up --interactive=0
```

`app/setup` keeps its existing responsibilities, including generated keys, starter-kit database migrations, and RBAC migrations.

`project-migrate/up` applies the separate project migration stream under:

```text
common/migrations/project/
```

The project migration stream uses its own migration history table and must not replace or rewrite the starter-kit migrations under `common/migrations/db/`.

## Starter-kit database migration workflow

Apply pending starter-kit database migrations:

```bash
php console/yii migrate/up
```

Revert the latest starter-kit database migration:

```bash
php console/yii migrate/down
```

When verifying a newly added reversible starter-kit migration during development, use:

```bash
php console/yii migrate/down
php console/yii migrate/up
```

Starter-kit database migrations live in:

```text
common/migrations/db/
```

and use the migration history table configured for the `migrate` controller.

## Project migration workflow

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

To revert all project migrations while leaving the starter-kit migration stream intact:

```bash
php console/yii project-migrate/down all --interactive=0
php console/yii project-migrate/up --interactive=0
```

Do not use `project-migrate/fresh`. Yii's `fresh` action drops the database schema before reapplying only the selected migration stream, which would also remove starter-kit tables.

## RBAC migration workflow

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
```

This workflow is destructive. Do not run it against production data.

The order matters: starter-kit database migrations establish the base schema, RBAC migrations restore authorization data, and project migrations are applied last because they may depend on the base tables.

## Verification guidance

When adding or modifying migrations:

- keep existing starter-kit migrations unchanged unless a task explicitly requires otherwise;
- add project-specific schema changes under `common/migrations/project/`;
- verify reversible starter-kit migrations with `migrate/down` followed by `migrate/up`;
- verify reversible project migrations with `project-migrate/down` followed by `project-migrate/up`;
- verify reversible RBAC migrations with `rbac-migrate/down` followed by `rbac-migrate/up`;
- use `migrate/fresh` only when a destructive full development reset is intended;
- never use `project-migrate/fresh`;
- keep starter-kit, RBAC, and project migrations as separate migration streams.

For general Yii2 console commands, continue to use [`docs/console.md`](console.md).
