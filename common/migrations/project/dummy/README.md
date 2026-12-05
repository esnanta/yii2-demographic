# Dummy Transaction Migrations

This optional migration stream is for synthetic, disposable development and test datasets only. It is separate from project schema, reference data and RBAC, and is never part of ordinary setup. The household baseline migration supplies 200 residents (190 WNI, 10 WNA), 50 families and 200 memberships. The second atomic migration adds 20 disability links, 60 marriages and 20 deaths.

After normal setup, confirm that the effective database is disposable and intended for development (or use the dedicated test console). Run explicitly:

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

See [console documentation](../../../../docs/console_project.md) and [implementation roadmap](../../../../todo/dummy-transaction-seed.md).
