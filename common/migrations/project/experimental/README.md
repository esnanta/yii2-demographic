# Experimental Transaction Migrations

This optional migration stream is for synthetic, disposable development and test datasets only. It is separate from project schema, reference data and RBAC, and is never part of ordinary setup. No dataset migrations exist yet.

After normal setup, confirm that the effective database is disposable and that YII_ENV is dev (or test with the dedicated test console). Run explicitly:

```bash
php console/yii project-experimental-migrate/up --interactive=0
php console/yii project-experimental-migrate/history
php console/yii project-experimental-migrate/new
```

To remove applied experimental migrations, after reviewing dependencies and confirming the target:

```bash
php console/yii project-experimental-migrate/down all --interactive=0
```

Rollback experimental migrations before rolling back project schema or reference data. Never use fresh for this stream. Only up, down, history and new are supported; CLI overrides of the migration path, namespaces, history table and database connection are disabled. The environment guard is not proof that a database is disposable. The independent history table uses the configured DB_TABLE_PREFIX; Yii may initialize it even when no dataset migration exists.

See [console documentation](../../../../docs/console_project.md) and [implementation roadmap](../../../../todo/experimental-transaction-seed.md).
