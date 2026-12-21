# Local console generator

This directory is intentionally ignored by Git and must be supplied separately on each
checkout. `console/config/console.php` registers `generator/...` and the equivalent
`code-generator/generator/...` module route. The generator needs the Composer development
Gii dependency and a prepared database. Demographic generation also needs the existing shared foundation classes.
`generator/base` checks that the existing foundation files are present; it does not
recreate them from the unrelated bundled templates.

`generator/model-list` discovers tables in the configured database's current or default
schema. Yii Gii reads their columns, constraints and relations. A table must use
the configured prefix and declare a primary key. This project supplies a
`persistenceContract` in `config/project-persistance.php` for tables with
`verlock` or `is_deleted` and models derived from the shared demographic base.
The contract provides the schema checks, foundation classes and version settings.
Projects using only native Yii persistence can leave `persistenceContract` unset.
Configure additional exclusions by logical (unprefixed) name
in `console/modules/generator/config/generator.php`.

Select tables by logical name or physical name with the configured prefix. Where Yii
provides schema names, a qualifier for the discovered schema is also accepted.
Names must resolve unambiguously. `model-all`, `search-all` and `crud-transaction`
require an explicit comma-separated `--tables` list. `model-group` and `search-group`
remain available for optional `modelGroups` configured as group names mapped to lists
of logical table names. Use `model-all --tables=...` for the former built-in groups.
The reference CRUD command keeps its configured scope and default selection.

Scalar defaults are generated for each business column, even when multiple columns
or internal audit fields share the same default value.

For ordinary tables the generator uses Yii ActiveRecord and ActiveQuery. Generate the
model first, then use `generator/crud <table> --dry-run --show-code`. Generate referenced
ordinary models first or select them together in a model batch. Ordinary SQL CRUD
supports integer and text primary keys, including composite keys. Assigned keys are
editable at creation and immutable through the generated update form. Keyless tables,
unsupported route keys, custom optimistic-lock contracts and binary/JSON CRUD fields
require application-specific handling. Use `crudResources` to exclude binary/JSON fields,
set a permission prefix, disable delete or configure a relation widget. Ordinary
relation widget settings require a lookup permission. Generated checks use
`<prefix>.<action>` and require the application to grant those permissions.

For reuse, configure `modelNamespace`, `searchNamespace`, `controllerNamespace` and
`viewRoot` with aliases and autoloading for the target application. Set
`plainControllerClass` to the application's controller with `checkAccess()` and
`flashSuccess()`, or use `yii\web\Controller` for self-contained checks and success flashes.

Preview without writing:

```bash
php console/yii generator/model-list
php console/yii generator/model resident --dry-run --show-code
php console/yii generator/model deceased --dry-run --show-code
php console/yii generator/model-all --tables=resident_move_in,resident_move_in_detail,birth --dry-run --show-code
php console/yii generator/crud-transaction --tables=resident --dry-run
php console/yii generator/crud-reference --dry-run --show-code
```

Check the effective database and its schema before generating. Review the printed
file operations, relations and validation rules. After the owner reviews base-model
previews, an interactive run requires separate confirmation for each changed group.
Only files marked as generated schema models are eligible for base replacement.
Noninteractive writes are rejected. Existing extended models, query and search models
are preserved. A customized CRUD file prevents the command from filling in missing
files for that resource.

Transaction scaffolds are not a complete master-detail workflow. Existing transaction
CRUD and move detail CRUD are configured as preserved; move header and birth scaffolds
omit delete actions. Review all generated code, authorization, expected-version handling,
and integration with project models before use. Do not rely on scaffolding as a substitute
for application-specific business logic or verification.
