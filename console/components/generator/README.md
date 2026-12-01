# Demographic Code Generator

A project-specific console development tool built on native Yii2 Gii. It generates schema-based ActiveRecord models and backend CRUD scaffolding without Mootensai. Run generation locally, review the output, and commit the generated application files separately.

## Requirements

- Install Composer development dependencies (including `yiisoft/yii2-gii`).
- Configure the project environment and database connection.
- Apply the project database migrations: `php console/yii project-migrate/up`.
- Ensure the target application directories are writable.
- Run commands from the repository root. Generate models before generating CRUD.

See [project console documentation](../../../docs/console_project.md) for migration streams.

## Directory structure

```text
console/components/generator/
├── README.md
├── ModelGenerator.php
├── CrudGenerator.php
├── config/
│   └── config.php
└── _gii/
    ├── model/
    │   ├── Generator.php
    │   ├── form.php
    │   └── templates/
    │       ├── model.php
    │       ├── model-extended.php
    │       └── query.php
    ├── crud/
    │   └── Generator.php
    └── templates/
        ├── controller.php
        ├── search.php
        └── views/
            ├── _form.php
            ├── _search.php
            ├── create.php
            ├── index.php
            ├── update.php
            └── view.php
```

The entry point is [GeneratorController](../../controllers/GeneratorController.php). It loads [config/config.php](config/config.php), delegates rendering to ModelGenerator or CrudGenerator, previews changes, requests confirmation and writes the selected files. Both components use native Gii CodeFile objects.

## Configuration

Edit `config/config.php` to configure table groups, generator classes, template aliases, message category and CRUD settings.

| Group | Logical tables |
| --- | --- |
| master | religion, education, occupation, nationality, province, regency, district, village |
| transaction | resident, family, family_member, family_card |

The prefix comes from the configured DB connection, not a hardcoded `t_`. Model commands accept logical names or their physical prefixed equivalents. The model Gii generator also enforces its demographic table allowlist in `_gii/model/Generator.php`; update that allowlist when extending the domain. The model namespace and shared base classes are fixed by that generator. The CRUD field conventions (internal columns, reference labels and helper mappings) are defined in `_gii/crud/Generator.php`.

## Commands

```bash
php console/yii help generator
php console/yii help generator/model
php console/yii generator/model-list
```

### Models

```bash
# Preview one table
php console/yii generator/model religion --dryRun=1

# Generate one table (confirmation required)
php console/yii generator/model religion

# Generate all configured tables
php console/yii generator/model-all

# Generate selected tables
php console/yii generator/model-all --tables=religion,education

# Generate by group
php console/yii generator/model-group master
php console/yii generator/model-group transaction

# Preview regeneration
php console/yii generator/model-all --dryRun=1
```

### CRUD

```bash
# Preview a master model and a demographic transaction model
php console/yii generator/crud --modelClass=District --dryRun=1
php console/yii generator/crud --modelClass=Resident --dryRun=1

# Generate a single CRUD
php console/yii generator/crud --modelClass=Religion

# Preview groups
php console/yii generator/crud-master --dryRun=1
php console/yii generator/crud-transaction --dryRun=1

# Generate selected master models
php console/yii generator/crud-master --modelClasses=Religion,Education

# Generate whole groups (confirmation required)
php console/yii generator/crud-master
php console/yii generator/crud-transaction
```

All generation actions support `--dryRun=1`. A dry run renders code and reports intended changes without writing files. Normal execution requests confirmation; the default answer is no. Nonzero exit status indicates an error. No permissions script runs automatically. Existing files can be reported as skipped; protected model/query files are excluded from the generated file list entirely.

## Generated files and regeneration

For Religion, the model generator creates:

| File | Responsibility | Overwrite policy |
| --- | --- | --- |
| common/models/base/Religion.php | Schema properties, labels, rules, relations and typed find() | Regenerate after preview |
| common/models/Religion.php | Custom domain logic | Create only |
| common/models/query/ReligionQuery.php | Custom query scopes | Create only |

The CRUD generator creates:

- `backend/controllers/ReligionController.php`
- `backend/models/search/ReligionSearch.php`
- `backend/views/religion/{_form,_search,create,index,update,view}.php`

Existing CRUD files are preserved. Template updates do not automatically update existing application files. Review and manually merge changes into customized CRUD files as appropriate. Do not edit generated base models by hand; update the generator or schema instead.

With the current 12 tables, a clean generation produces 36 model/query files and potentially 96 CRUD files. Actual counts depend on existing files.

## Model conventions

- Canonical models extend generated base models, which extend `common\base\BaseActiveRecord`.
- Queries extend `common\base\BaseQuery`.
- Table names use Yii prefix placeholders.
- Native Gii schema rules and foreign-key relations are reused; relations target canonical models.
- UUID and audit behaviors are inherited, not generated repeatedly.
- Internal audit, UUID and soft-delete fields are excluded from user input rules.
- Unique validation includes soft-deleted records to match database uniqueness constraints.
- Custom business validation belongs in extended models, not generated base models.

## CRUD conventions

- Controllers extend `common\base\BaseController` and check permissions such as `religion.index`, `religion.view`, `religion.create`, `religion.update` and `religion.delete`. Compound model permission prefixes use lower camel case (e.g. `familyMember.index`).
- Delete uses POST and the model's soft-delete contract; failed deletion is not treated as success.
- Forms use safe attributes, Bootstrap 4 and date inputs; internal attributes are excluded.
- Reference options are prepared in controllers, not queried in views.
- Foreign keys display reference labels; demographic codes use the shared helpers.
- Search models filter domain fields, eager-load configured relations and exclude deleted records by default through BaseQuery.
- Action buttons follow RBAC permissions. Server-side authorization is still mandatory.

RBAC permissions must be created separately using the project RBAC migration stream. Generating CRUD does not grant access or register navigation.

## Maintenance and verification

1. Change database structure using project migrations.
2. Preview model regeneration.
3. Review the base model diff, then generate locally.
4. Keep custom model and query changes intact.
5. Preview CRUD before creating missing files.
6. Review PHP syntax, permissions, form validation, reference queries, and INSERT/UPDATE/delete behavior before using generated CRUD.

Local model-list, Religion model dry-run and generation of all 36 model files were confirmed by the project owner. District and Resident CRUD dry runs were also confirmed before the directory relocation. Recheck commands after relocation.

Current limitations: reference dropdowns load all active choices; large resident/family lookups and cascading geographic dropdowns need further work. Server-side domain validation, related-record access policies, sensitive grid fields, restore UI and RBAC migrations remain separate tasks. A successful preview does not prove generated PHP or database operations work at runtime.

The backend development Gii model registration points to the same relocated model generator; the starter-kit CRUD generator remains separate. Console generation is the preferred project workflow.
