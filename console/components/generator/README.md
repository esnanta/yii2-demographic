# Console Code Generator

A console development tool built on native Yii2 Gii. It generates schema-based ActiveRecord models, query classes and backend CRUD scaffolding using configurable table groups and templates. Run generation locally, review the output, and commit the generated application files separately.

## Requirements

- Install Composer development dependencies (including `yiisoft/yii2-gii`).
- Configure the project environment and database connection.
- Apply the project database migrations: `php console/yii project-migrate/up`.
- Ensure the target application directories are writable.
- Run commands from the repository root. Generate models before generating CRUD; model commands also create missing backend search models after their dependencies are available.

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

The `groups` setting maps group names to lists of logical table names. The `master` and `transaction` groups are used by the corresponding CRUD commands. Consult the configuration for the available tables.

The prefix comes from the configured DB connection, not a hardcoded `t_`. Model commands accept logical names or their physical prefixed equivalents. Console model generation passes the configured table groups as the model Gii allowlist; the standalone web model generator retains its existing default table list. The model namespace and shared base classes are fixed by that generator. The CRUD generator implements shared mechanics in `_gii/crud/Generator.php`. Project-specific reference/helper mappings, listing profiles, numeric fields, hints and default ordering are configured in `config/config.php`.

## Commands

```bash
php console/yii help generator
php console/yii help generator/model
php console/yii generator/model-list
```

Replace `TABLE_NAME`, `ANOTHER_TABLE`, `MODEL_NAME` and `ANOTHER_MODEL` in the examples with actual configured table names or model class names before running the commands.

### Shared foundation

```bash
php console/yii generator/base --dryRun=1
php console/yii generator/base
```

Creates missing `common/base/{BaseActiveRecord,BaseController,BaseQuery}.php` and `common/behaviors/{AuditBehavior,UuidBehavior}.php` from self-contained console templates. Existing regular files are preserved even when customized; identical files are unchanged. Unsafe targets (including symlink directories) are rejected. No overwrite option is provided. No database schema changes are performed. Model generation commands automatically preview and offer missing foundation files before rendering dependent models. A dry run with missing foundation reports blocked model generation without writing; declining foundation creation stops dependent generation. All selected table schemas are checked before any files are written. The target must use the existing common/backend/console namespace and alias conventions, shared audit/UUID/soft-delete/verlock schema, configured RBAC and the existing alert flash layout and translations. Review the target project configuration and dependencies before use.

### Models

```bash
# Preview one table
php console/yii generator/model TABLE_NAME --dryRun=1

# Generate one table (confirmation required)
php console/yii generator/model TABLE_NAME

# Generate all configured tables
php console/yii generator/model-all

# Generate selected tables
php console/yii generator/model-all --tables=TABLE_NAME,ANOTHER_TABLE

# Generate by group
php console/yii generator/model-group master
php console/yii generator/model-group transaction

# Preview regeneration
php console/yii generator/model-all --dryRun=1
```

### Search models only

```bash
php console/yii generator/search --modelClass=Religion --dryRun=1
php console/yii generator/search-all --dryRun=1
php console/yii generator/search-group master --dryRun=1
php console/yii generator/search-group transaction --tables=resident,marriage --dryRun=1
```

Remove `--dryRun=1` to create missing files after confirmation. Search-only generation reuses the CRUD generator and `search.php` template; it does not generate controllers or views. Existing search classes are preserved. The base, extended and query classes must exist before search scaffolding can be rendered. During a clean model-generation dry run, missing dependencies are reported as blocked; normal generation can create them before rendering search. If dependencies remain missing, normal execution reports an error.

### CRUD

```bash
# Preview one model
php console/yii generator/crud --modelClass=MODEL_NAME --dryRun=1

# Generate a single CRUD
php console/yii generator/crud --modelClass=MODEL_NAME

# Preview groups
php console/yii generator/crud-master --dryRun=1
php console/yii generator/crud-transaction --dryRun=1

# Generate selected master models
php console/yii generator/crud-master --modelClasses=MODEL_NAME,ANOTHER_MODEL

# Preview explicit overwrite of changed CRUD files
php console/yii generator/crud-master --overwrite=1 --dryRun=1

# Regenerate changed CRUD files (confirmation required)
php console/yii generator/crud-master --overwrite=1

# Generate whole groups (confirmation required)
php console/yii generator/crud-master
php console/yii generator/crud-transaction
```

All generation actions support `--dryRun=1`. A dry run renders code and reports intended changes without writing files. Normal execution requests confirmation separately for base, extended, query and search model groups when there are files to write; the default answer is no. Declining one group does not approve another. Noninteractive writes (`--interactive=0`) are rejected; noninteractive dry runs are allowed. Nonzero exit status indicates an error. No permissions script runs automatically. Existing files can be reported as skipped; protected model/query files are excluded from the generated file list entirely.

## Generated files and regeneration

For a model named `Example` (illustrative), the model generator creates:

| File | Responsibility | Overwrite policy |
| --- | --- | --- |
| common/models/base/Example.php | Schema properties, labels, rules, relations and typed find() | Regenerate after preview |
| common/models/Example.php | Custom domain logic | Create only |
| common/models/query/ExampleQuery.php | Custom query scopes | Create only |
| backend/models/search/ExampleSearch.php | Backend filtering and sorting | Create only |

The CRUD generator creates:

- `backend/controllers/ExampleController.php`
- `backend/models/search/ExampleSearch.php`
- `backend/views/example/{_form,_search,create,index,update,view}.php`

Existing CRUD files are preserved by default. All CRUD generation actions accept `--overwrite=1` to explicitly replace changed existing controllers and views after confirmation, but existing search models remain protected even with this flag. Identical files are reported as unchanged and are not rewritten. Without overwrite, changed existing CRUD files are reported as skipped. Preview with `--dryRun=1` and review or commit local customizations before overwriting; manual changes in selected CRUD files will be replaced. The overwrite option does not apply to model commands or change protection of extended models and query classes. Do not edit generated base models by hand; update the generator or schema instead.

A clean model generation produces four files per table (base, extended, query and search); a subsequent CRUD generation produces the controller and six standard views if missing, with search preserved. CRUD preview still renders all eight candidate files. Actual counts depend on existing files and approved groups.

## Model conventions

- Canonical models extend generated base models, which extend `common\base\BaseActiveRecord`.
- Queries extend `common\base\BaseQuery`.
- Table names use Yii prefix placeholders.
- Native Gii schema rules and foreign-key relations are reused; relations target canonical models.
- UUID and audit behaviors are inherited, not generated repeatedly.
- Internal audit, UUID, soft-delete and verlock fields are excluded from user input rules. The schema must already contain all shared foundation columns, a single integer id primary key, a non-null integer verlock defaulting to 0, a non-null is_deleted flag defaulting to 0 and nullable audit actor/deletion/update fields; its PHPDoc metadata and label are generated, and optimistic locking is inherited from BaseActiveRecord.
- Unique validation includes soft-deleted records to match database uniqueness constraints.
- Custom business validation belongs in extended models, not generated base models.

## CRUD conventions

- Generated Create, Update and Delete actions call the shared `flashSuccess()` helper after successful persistence and version checks. Custom base controllers must extend `common\base\BaseController` and preserve its access, version and flash contracts. The target needs the `backend` translation catalogue and session alert layout. Existing controllers are adapted in place, not regenerated.

- Controllers extend `common\base\BaseController` and check permissions such as `example.index`, `example.view`, `example.create`, `example.update` and `example.delete`. Compound model permission prefixes use lower camel case (e.g. `exampleItem.index`).
- Delete uses POST and the model's soft-delete contract; failed deletion is not treated as success.
- Forms use safe attributes, Bootstrap 4 and date inputs; internal attributes are excluded.
- Models in the configured master group show creation and update audit timestamps and usernames only in the detail view. Audit columns remain excluded from the grid, forms and search filters. Other groups retain the default display columns.
- Reference options are prepared in controllers, not queried in views.
- Foreign keys display reference labels; configured coded attributes use shared helpers.
- Search models filter domain fields, eager-load configured relations and exclude deleted records by default through BaseQuery. Generated sort attributes explicitly include primary keys and domain fields, not verlock or other internal columns.
- Action buttons follow RBAC permissions. Server-side authorization is still mandatory.

RBAC permissions must be created separately using the project RBAC migration stream. Generating CRUD does not grant access or register navigation.

## Template-first maintenance

The demographic console templates are the source of shared MVC conventions. Change the appropriate generator or template before applying a common presentation or scaffolding improvement to existing modules. Keep schema-based base models and protected extended models/query classes separate. Do not copy demographic conventions into the independent starter-kit web CRUD templates.

- GridView uses concise model-specific listing profiles, auto table layout, scrollable tables and permission-aware action buttons.
- Advanced search is the single filter form (no duplicate inline GridView filters), stays expanded when search parameters are present, and retains all domain fields with date inputs, positive reference IDs, helper filters, bounded pagination and deterministic default sorting. Income amounts use digit-oriented text inputs and exact numeric filters; an empty maximum means no upper limit. Generated controllers request options from the configured related models; no controller-level referenceOptions() method is required. Derived Resident status fields are searchable but remain excluded from persistence forms.
- Related extended models provide referenceOptions() where needed. Each model owns selection, labels and sorting; the generator only emits calls and reuses identical lookups within an action. BaseActiveRecord and generated base models do not require this optional domain method.
- DetailView retains domain fields and optional master audit information; forms use safe attributes, validation feedback and permission-aware Cancel/Back navigation.
- Special workflows (status synchronization, restoration, family succession and transfer, custom search scopes) remain hand-written extensions. The generator does not reconstruct these custom CRUD changes on overwrite.

## Maintenance and verification

1. Change database structure using project migrations.
2. Preview model regeneration.
3. Review the base model diff, then generate locally.
4. Keep custom model and query changes intact.
5. Preview CRUD before creating missing files.
6. Review PHP syntax, permissions, form validation, reference queries, and INSERT/UPDATE/delete behavior before using generated CRUD.

Current limitations: reference dropdowns load all active choices; large reference datasets may require paginated or asynchronous lookups, and dependent dropdowns require additional implementation. Server-side domain validation, related-record access policies, sensitive grid fields, restore UI and RBAC migrations remain separate tasks. A successful preview does not prove generated PHP or database operations work at runtime. VL.3 first tranche adds generator ownership and internal-field protections; Generated CRUD templates now carry hidden update versions and POST delete versions, validate expected versions and map stale conflicts to HTTP 409 (malformed/missing versions to 400). Runtime template and domain integration verification remains pending; existing MVC is not changed. Do not regenerate existing controllers/views for the verlock revision.

The backend development Gii model registration points to the same model generator; the starter-kit CRUD generator remains separate. Console generation is the preferred project workflow.

### Notification verification

The project uses the `backend` catalogue for standard CRUD success messages and the existing alert session layout. The receiving layout must retrieve the alert payload once with `getFlash('alert', null, true)` and render its body and options from that payload; explicit consumption prevents repeated alerts on refresh. Run `ConsoleGeneratorTest`, `FoundationGeneratorTest`, `DemographicTranslationTest`, and the backend functional suite using the commands in [testing documentation](../../../tests/README.md). Existing-project dry-run and full regression checks passed (131 tests, 20494 assertions); isolated clean-target generation also passed.

### Clean-target smoke test

Run `vendor/bin/codecept run -c tests/common unit FoundationGeneratorTest` with the dedicated `TEST_DB_*` connection. The clean-target case starts a fresh PHP process, redirects common/backend aliases to a disposable directory, uses the existing test schema for metadata (no schema or data writes), and exercises the real generator confirmation/write flow. It checks generated class origins, syntax, repeatability, protected customizations and standard BaseController inheritance. This is not a complete independent Yii2 installation or a browser test; verify target-specific dependencies, user model, reference helpers, translations, RBAC and layout separately. Owner-local verification passed on 2026-12-06: FoundationGeneratorTest 4 tests, 44 assertions, including the clean-target case.
