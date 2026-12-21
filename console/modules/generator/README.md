# Console code generator

The generator scaffolds Yii2 MVC from database schema, technical settings, and the configured persistence contract. Implement resource-specific validation, workflows, and CRUD restrictions in application-owned code.

## Setup

1. Install Composer development dependencies, including Yii2 Gii. The project already registers `generator/...` and its alias `code-generator/generator/...` in [console/config/console.php](../../config/console.php).
2. Review [module settings](config/generator.php). List infrastructure exclusions by logical (unprefixed) name. This project uses [project-persistance.php](config/project-persistance.php) for the shared demographic persistence contract, including audit, UUID, soft deletion, and `verlock`. For native Yii persistence, leave `persistenceContract` unset. On another project, configure the model, search, and controller namespaces, their Yii aliases and autoloading, and the view root. Use `yii\web\Controller` or a base controller that provides `checkAccess()` and `flashSuccess()`.
3. Connect the console to a prepared development database. Discovery reads the current or default schema and respects the connection's table prefix. Eligible tables need a primary key and must satisfy any applicable persistence contract. Use logical or physical table names. Schema-qualified names work when Yii supplies that qualifier for the discovered table.

## Commands

Run these from the repository root. Use `php console/yii help generator/<command>` for command help.

| Command | Purpose |
| --- | --- |
| `generator/model-list` | List eligible tables. |
| `generator/base` | Check the configured foundation files. |
| `generator/model TABLE`, `generator/search TABLE` | Scaffold models and queries, or create a missing search model. |
| `generator/model-all`, `generator/search-all` | Scaffold all eligible tables. |
| `generator/model-group GROUP`, `generator/search-group GROUP` | Use an optional `modelGroups` entry. Use `--tables` to narrow the group. |
| `generator/crud TABLE` | Scaffold CRUD for a reviewed ActiveRecord model. |
| `generator/crud-master` | Scaffold master CRUD for eligible tables that use the configured persistence contract. |
| `generator/crud-transaction` | Scaffold transaction CRUD for eligible tables that use the configured persistence contract. |

All four batch commands accept `--tables=A,B` to narrow discovery to the named tables. Omit `--tables` to use the eligible tables discovered in the configured database. Both paths honor `excludedTables`, including the starter-kit tables. Master and transaction batches also require the configured persistence contract. Automatic CRUD batches report and skip tables without an ActiveRecord model. Naming such a table in `--tables` reports a dependency error. Generate and review the ActiveRecord models before scaffolding their CRUD.

With `--force`, omitting `--tables` can overwrite changed MVC targets across the full batch. Review the dry run before confirming writes.

CRUD field selection uses schema columns and the existing technical exclusions. Forms use safe model attributes and omit auto-increment columns. The expected version is submitted as a hidden input on updates.

## Preview and generate

```bash
php console/yii generator/model-list
php console/yii generator/model religion --dry-run --show-code
php console/yii generator/crud religion --dry-run --show-code
```

Preview with `--dry-run` and add `--show-code` to inspect the PHP. Review the file operations, model rules and relations, and any base-model replacement before rerunning the command without the preview flags. Writes require an interactive terminal and separate confirmation for each changed group. Generate and review referenced ordinary models first or select them together in a model batch.

Use `--force` with model and search commands (including batch and group variants) or with `crud`, `crud-master`, and `crud-transaction` to replace changed MVC targets. Review the proposed overwrites first.

```bash
php console/yii generator/model resident --force --dry-run --show-code
php console/yii generator/crud-master --tables=district --force --dry-run
```

The dry run reports each target without writing any target files or directories. The same plan is shown before interactive confirmation.

| Ownership | Files | Missing, either mode | Existing, default | Existing, force |
| --- | --- | --- | --- | --- |
| Schema-owned | Base model | `CREATE` | `UPDATE` if the content changes and the existing file has the generated schema marker. Identical files, unmarked files, and files marked `@generator-preserve` show `SKIP`. | Same as default. |
| Application-owned | Extended model, query, search model, controller, and view | `CREATE` | `SKIP` | `OVERWRITE` if content differs. Identical content shows `SKIP`. |

The generator plans each target independently. For example, it can create a missing update view and search partial alongside an existing custom form. Check reported dependency errors and review compatibility messages before confirming a partial scaffold. By default, existing application-owned files are preserved byte for byte. With `--force`, the plan warns that overwriting discards customizations. Writes still require a terminal and interactive confirmation for each changed group. Cancelling any confirmation leaves all targets untouched. The legacy `--overwrite` and `--overwrite-views` flags are rejected.

Force mode replaces only the listed MVC targets using the same templates as default generation. This is a file overwrite operation. Files outside the plan, including extra views, remain in place. Foundation and search support files retain their existing protection. The generator does not perform application reset or database updates.

## Customize the scaffold

The index activates up to five data columns in schema order. Customize application-owned files for resource-specific layouts and workflows. Ordinary CRUD supports integer and text primary keys, including composite keys. The generated update action keeps keys immutable. Use `crudResources` to configure permission prefixes, relation widgets with explicit permissions, excluded fields, and the technical delete-scaffolding option. Exclude binary or JSON fields from CRUD or handle them in application code. Review authorization before use. The generator does not grant permissions or implement master-detail workflows.
