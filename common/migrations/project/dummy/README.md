# Dummy Transaction Migrations

Optional, deterministic datasets for disposable development and test databases. This stream is excluded from normal setup and uses the independent, prefixed `{{%system_project_dummy_migration}}` history table.

## Requirements and commands

Apply the normal schema and reference migrations first. The active reference catalogue must include the disability seed UUIDs, and starter-kit user ID `1` must exist for audit attribution. Verify the effective database before running; the controller has no environment guard.

```bash
php console/yii project-dummy-migrate/up --interactive=0
php console/yii project-dummy-migrate/history
php console/yii project-dummy-migrate/new
```

After confirming the target and reviewing dependencies, roll back dummy data before schema or reference migrations:

```bash
php console/yii project-dummy-migrate/down all --interactive=0
```

Never use `project-dummy-migrate/fresh`: it drops the schema, not just dummy data. Do not override the configured migration path, history or connection for routine operations. See [console workflows](../../../../docs/console_project.md#optional-dummy-transaction-migrations).

## Dataset

| Migration | Records and scenarios |
| --- | --- |
| Households | 200 residents (190 WNI, 10 WNA), 50 families, 200 memberships; initially alive with unknown marital status |
| Events | 20 disability links, 60 marriages and 20 deaths; final population: 180 alive, 20 deceased |

Events include 35 ongoing marriages, 10 ended by spouse death, 10 sequential divorces and five proposal/engagement-only records. Deaths comprise 10 spouses, eight parents and two children; no family head dies.

New dummy death records use the death date as their synthetic `issued_date`.

The reference date is `2026-12-05`; local random generators use fixed seeds. Resident and membership numbers are `family number * 10 + slot` (head `1`, spouse `2`, children `3–6`, parent `7`). Reapplication preserves UUIDs, business fields and relationships, but numeric IDs and audit timestamps may differ. Status transitions increment resident versions once per migration direction.

## Rollback and import testing

Each migration is atomic; the complete up/down sequence is not. If it stops partway, inspect history and resolve the reported prerequisite or dependency before retrying. Rollback validates owned records and rejects changed or missing business data and external legal events involving dummy residents. Household rollback permits advanced resident versions when business fields are restored; foreign keys protect other dependents. Changed references can also block rollback. Do not force cleanup by marking migrations or disabling foreign keys.

The event rollback also requires each dummy death's `issued_date` to match its
death date. Previously applied datasets with a different value are rejected and
must be reviewed before any cleanup; the migration does not update existing rows.

Rollback removes only migration-owned UUIDs, not manually created or XLSX-imported residents. Soft-deleted residents retain their reserved NIK. For repeated imports, use unused synthetic NIKs or a separate disposable database. Physical cleanup requires identifying the exact records, inspecting dependencies including deleted rows, backing up, and reviewing the targeted operation; do not truncate residents. For a full disposable database rebuild, see [destructive development reset](../../../../docs/console_project.md#destructive-development-reset).

See the [implementation roadmap](../../../../todo/dummy-transaction-seed.md) for verification details and limitations.## Empty and reseed for manual import testing

Use `php console/yii project-dummy-migrate/reset` on a disposable development database to permanently remove all six demographic transaction tables' rows, including manually imported and soft-deleted residents. Stop application writes, back up needed data, review counts and type `RESET <database-name>` when prompted. The command requires interactive development/test mode and InnoDB; foreign keys remain enabled. It clears only dummy migration history entries in the same transaction, preserving the base marker, schema, master data, users, RBAC and ordinary migration histories. Auto-increment counters are retained. Then run `php console/yii project-dummy-migrate/up` to reseed, or import XLSX directly into the empty baseline. Native dummy rollback remains limited to seed-owned records and is not the reset workflow. See [project console workflows](../../../../docs/console_project.md).


