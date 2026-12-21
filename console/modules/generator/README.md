# Local console generator

This directory is intentionally ignored by Git and must be supplied separately on each
checkout. `console/config/console.php` registers `generator/...` and the equivalent
`code-generator/generator/...` module route. The generator needs the development Gii
dependency, the existing shared foundation classes and a migrated project database.
`generator/base` checks that the existing foundation files are present; it does not
recreate them from the unrelated bundled templates.

`console/modules/generator/config/generator.php` explicitly selects the project tables and their groups.
Yii Gii reads columns, constraints and relations from the configured DB schema, using
the configured table prefix. It checks the project's primary-key, audit, soft-delete,
UUID and optimistic-lock column contract. The adaptation has not yet been verified
end to end against the target database.
Scalar defaults are generated for each business column, even when multiple columns
or internal audit fields share the same default value.

Preview without writing:

```bash
php console/yii generator/model-list
php console/yii generator/model resident --dry-run --show-code
php console/yii generator/model deceased --dry-run --show-code
php console/yii generator/model-group transaction --tables=resident_move_in,resident_move_in_detail,resident_move_out,resident_move_out_detail,birth --dry-run --show-code
php console/yii generator/crud-reference --dry-run --show-code
```

Check the effective database and its schema before generating. Review the printed
file operations, relations and validation rules. After the owner reviews base-model
previews, an interactive run requires separate confirmation for each changed group.
Noninteractive writes are rejected. Existing extended models, query and search models
are preserved. Existing customized controllers and views must not be overwritten.

Transaction scaffolds are not a complete master-detail workflow. Existing transaction
CRUD and move detail CRUD are configured as preserved; move header and birth scaffolds
omit delete actions. Review all generated code, authorization, expected-version handling,
and integration with project models before use. Do not rely on scaffolding as a substitute
for application-specific business logic or verification.
