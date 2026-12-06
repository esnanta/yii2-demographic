# Dummy Transaction Migrations

This optional migration stream is for synthetic, disposable development and test datasets only. It is separate from project schema, reference data and RBAC, and is never part of ordinary setup. The household baseline migration supplies 200 residents (190 WNI, 10 WNA), 50 families and 200 memberships. The second atomic migration adds 20 disability links, 60 marriages and 20 deaths.

Prerequisites: completed ordinary schema and reference migrations, the existing active reference catalogue (including the disability seed UUIDs), and a persisted starter-kit user with ID 1 for audit attribution. After normal setup, confirm that the effective database is disposable and intended for development (or use the dedicated test console). Run explicitly:

```bash
php console/yii project-dummy-migrate/up --interactive=0
php console/yii project-dummy-migrate/history
php console/yii project-dummy-migrate/new
```

To remove applied dummy migrations, after reviewing dependencies and confirming the target:

```bash
php console/yii project-dummy-migrate/down all --interactive=0
```

Rollback dummy migrations before rolling back project schema or reference data. Never use fresh for this stream. The controller inherits standard Yii migration actions and options without custom guards. Operators must verify the target and avoid production. Do not override the configured path, history or connection for routine dummy operations. The independent history table uses the configured DB_TABLE_PREFIX; Yii may initialize it even when no dataset migration exists.

The household migration uses a fixed reference date (2026-12-05) and local seeded random generator. Resident and membership numbers are family number * 10 + slot (head 1, spouse 2, children 3–6, parent 7); identifiers are synthetic and stable. All residents are initially alive with unknown marital status; legal events are added later. One atomic migration inserts resident, family and family_member and removes them in reverse order. Rollback compares business fields and refuses missing, deleted or changed rows; resident versions may legitimately advance through subsequent status migrations, so a restored business state is eligible for deletion even if its version differs. Foreign keys protect unrelated dependents. Reference labels/IDs must still resolve as at application; if reference rows have changed, stop and inspect rather than forcing rollback.

The event migration uses the same household UUID numbering. It adds 35 ongoing marriages, 10 marriages ended by spouse death, 10 sequential divorces (five single heads, external partners), and five proposal/engagement-only records. Deaths are ten spouses, eight older parents and two children; no family head dies and existing membership history is retained. Disability types and residents are selected using a separate fixed local random seed. Final resident statuses are 180 alive and 20 deceased, including 10 surviving widowed spouses. The frozen scenario status transitions increment resident versions once per migration direction; the common unit test verifies that the canonical status synchronizer makes no correction. Rollback checks owned event rows and rejects external legal events involving dummy residents before removing data. Reference disability UUIDs must exist and remain active. Do not edit dummy records before rolling back.

## Empty and reseed for manual import testing

The controller inherits Yii's migration actions; an empty subclass is intentional. On a verified disposable development database, use the interactive command `php console/yii project-dummy-migrate/down all` to remove seed-owned rows, inspect `php console/yii project-dummy-migrate/history`, then use `php console/yii project-dummy-migrate/up` when the baseline is needed again. Do not run up before testing against an empty baseline if that is the goal.

Dummy rollback deletes only the deterministic UUIDs owned by these migrations. Manually created or XLSX-imported residents are not dummy migration records, even when their data is synthetic. They remain after rollback. Ordinary resident deletion is soft deletion; its NIK remains reserved, including for import. For repeated import testing, use new unused synthetic NIKs or a separate disposable database. If physical removal of previously imported rows is needed, identify the exact synthetic records, inspect all dependencies (including deleted rows), back up the database, and use an explicitly reviewed cleanup limited to those records. Do not truncate resident or disable foreign keys. There is no generic hard-delete/reset action for arbitrary imported residents in this migration controller.

For a completely clean disposable development database, including manually imported data, the destructive full-schema rebuild is documented in [project console workflows](../../../../docs/console_project.md#destructive-development-reset). It also removes unrelated data and is not the normal dummy rollback procedure.

## Lifecycle and limitations

Each migration is atomic, but the two-migration command is not one transaction. If events fail, households may remain applied; inspect history and correct the prerequisite before retrying. If household rollback is blocked after events have been reverted, the household baseline remains. Do not mark migrations or disable foreign keys to force cleanup. Resolve the blocking dependency deliberately, or retain the data. Reapplying an unchanged dataset preserves UUIDs, business fields and relationships; numeric IDs and audit timestamps may differ. Auto-increment counters are not restored by rollback. Data is intended for testing, not population statistics. Application edits can prevent rollback; use a disposable development database and retain a backup where needed.

Owner verification on 2026-12-05: both migrations reverted successfully, history became empty, both reapplied with all 550 rows, and repeated up found no pending migrations. Final regression: 92 tests, 12,356 assertions across common unit, console unit, backend functional and frontend functional suites; all passed. Expanded dependency rejection, deterministic reapply and unchanged ordinary migration history/reference snapshots passed. Verification limitations are recorded in the roadmap.

See [console documentation](../../../../docs/console_project.md) and [implementation roadmap](../../../../todo/dummy-transaction-seed.md).
