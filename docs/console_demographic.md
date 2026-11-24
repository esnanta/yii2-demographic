# Demographic Console Commands

This document extends [`docs/console.md`](console.md) with console workflows specific to the `yii2-demographic` project.

The base console documentation remains unchanged. Use this file for project-specific database provisioning, migration verification, and destructive development reset procedures.

## Database provisioning

Database creation is explicit and separate from Yii migrations.

Create the application database configured by `DB_DSN` before running application setup:

```bash
php console/yii db/create demographic
php console/yii app/setup
```

`db/create demographic` ensures that the configured database exists. It does not create application tables.

`app/setup` keeps its existing responsibilities, including generated keys, database migrations, and RBAC migrations.

## Database migration workflow

Apply pending application database migrations:

```bash
php console/yii migrate/up
```

Revert the latest application database migration:

```bash
php console/yii migrate/down
```

When verifying a newly added reversible migration during development, use:

```bash
php console/yii migrate/down
php console/yii migrate/up
```

Application database migrations live in:

```text
common/migrations/db/
```

and use the migration history table configured for the `migrate` controller.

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

For a complete application-database schema reset in a development environment:

```bash
php console/yii migrate/fresh --interactive=0
php console/yii rbac-migrate/up --interactive=0
```

This workflow is destructive. Use it only against a development or disposable database.

`migrate/fresh` resets the application database migration stream and reapplies the migrations under `common/migrations/db/`. RBAC migrations are maintained separately, so run `rbac-migrate/up` afterward.

Do not run destructive migration commands against production data.

## Verification guidance

When adding or modifying migrations:

- keep existing starter-kit migrations unchanged unless a task explicitly requires otherwise;
- add demographic-specific schema changes as new migrations;
- verify reversible database migrations with `migrate/down` followed by `migrate/up`;
- verify reversible RBAC migrations with `rbac-migrate/down` followed by `rbac-migrate/up`;
- use `migrate/fresh` only when a destructive full development reset is intended;
- keep database migrations and RBAC migrations as separate migration streams.

For general Yii2 console commands, continue to use [`docs/console.md`](console.md).
