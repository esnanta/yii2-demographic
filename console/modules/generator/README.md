# Console code generator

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
| `generator/model-all --tables=A,B`, `generator/search-all --tables=A,B` | Select an explicit batch. |
| `generator/model-group GROUP`, `generator/search-group GROUP` | Use an optional `modelGroups` entry. Use `--tables` to narrow the group. |
| `generator/crud TABLE` | Scaffold CRUD for a reviewed ActiveRecord model. |
| `generator/crud-reference` | Preview or create CRUD for the configured reference tables. Use `--tables` to narrow the selection. |
| `generator/crud-transaction --tables=A,B` | Preview or create transaction scaffolding for an explicit selection. |

## Preview and generate

```bash
php console/yii generator/model-list
php console/yii generator/model religion --dry-run --show-code
php console/yii generator/crud religion --dry-run --show-code
```

Preview with `--dry-run` and add `--show-code` to inspect the PHP. Review the file operations, model rules and relations, and any base-model replacement before rerunning the command without the preview flags. Writes require an interactive terminal and separate confirmation for each changed group. Generate and review referenced ordinary models first or select them together in a model batch.

Only files marked as generated schema models are eligible for replacement. Existing extended models, queries, searches, controllers, and views are preserved. A customized CRUD file blocks partial generation for that resource. The CRUD overwrite flags are rejected.

## Customize the scaffold

The index activates up to five data columns in schema order. Customize application-owned files for resource-specific layouts and workflows. Ordinary CRUD supports integer and text primary keys, including composite keys. The generated update action keeps keys immutable. Use `crudResources` to configure permission prefixes, relation widgets with explicit permissions, delete availability, and excluded fields. Exclude binary or JSON fields from CRUD or handle them in application code. Review authorization before use. The generator does not grant permissions or implement master-detail workflows.
