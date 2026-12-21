<?php

namespace console\modules\generator\_gii\model;

use console\modules\generator\Module;
use RuntimeException;
use Yii;
use yii\db\ActiveRecord;
use yii\db\Schema;
use yii\db\TableSchema;
use yii\gii\generators\model\Generator as NativeGenerator;

/** Project Gii adapter. Rendering works before the shared persistence classes are installed. */
final class Generator extends NativeGenerator
{
    public $useTablePrefix = true;
    public string $modelNamespace = 'common\\models';
    public string $searchNamespace = 'backend\\models\\search';

    private ?array $discoveredSchemas = null;

    public function dateRangeSupport(): array
    {
        $source = file_get_contents(__DIR__ . '/templates/DateRange.php');
        if ($source === false) {
            throw new RuntimeException('Unable to read the project date range template.');
        }
        $source = str_replace('namespace backend\\models\\search;', "namespace {$this->searchNamespace};", $source);
        return [$this->namespacePath($this->searchNamespace) . '/DateRange.php' => $source];
    }

    private function namespacePath(string $namespace): string
    {
        return Yii::getAlias('@' . str_replace('\\', '/', $namespace));
    }

    public function modelClassForTable(string $table): string
    {
        return $this->modelNamespace . '\\' . $this->generateClassName($this->schemaForTable($table)->fullName);
    }

    public function schemaForTable(string $table): TableSchema
    {
        $schema = $this->getDiscoveredSchemas()[$table] ?? throw new RuntimeException("Ineligible table $table.");
        if ($schema->primaryKey === []) {
            throw new RuntimeException("Table $table has no primary key.");
        }
        if (($contract = $this->persistenceContract($schema)) !== null) {
            $contract['validateSchema']($schema, $table, Module::projectConfig());
        }
        return $schema;
    }

    public function persistenceContract(TableSchema $schema): ?array
    {
        $contract = Module::projectConfig()['persistenceContract'] ?? null;
        if ($contract === null) {
            return null;
        }
        $class = $this->modelNamespace . '\\' . $this->generateClassName($schema->fullName);
        return is_subclass_of($class, $contract['modelBaseClass'])
            || array_intersect(array_keys($schema->columns), $contract['markerColumns']) !== []
            ? $contract
            : null;
    }

    public function listTables(): array
    {
        $tables = [];
        foreach (array_keys($this->getDiscoveredSchemas()) as $name) {
            try {
                $this->schemaForTable($name);
                $tables[] = $name;
            } catch (RuntimeException) {
                // Keep incompatible tables out of the list. Explicit selection reports the reason.
            }
        }
        return $tables;
    }

    /** @return array<string, TableSchema> Discovered schemas keyed by logical table name. */
    private function getDiscoveredSchemas(): array
    {
        if ($this->discoveredSchemas !== null) {
            return $this->discoveredSchemas;
        }
        $db = $this->getDbConnection();
        if ($db === null) {
            throw new RuntimeException("Missing database connection {$this->db}.");
        }
        $prefix = (string) $db->tablePrefix;
        if (!preg_match('/^[a-zA-Z0-9_]*$/D', $prefix)) {
            throw new RuntimeException('Unsupported table prefix for Gii.');
        }

        $excluded = Module::projectConfig()['excludedTables'];
        $schemas = [];
        $classes = [];
        $dbSchema = $db->getSchema();
        foreach ($dbSchema->getTableSchemas($dbSchema->defaultSchema ?? '', true) as $schema) {
            if (!str_starts_with($schema->name, $prefix)) {
                continue;
            }
            $name = substr($schema->name, strlen($prefix));
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $name) || in_array($name, $excluded, true)) {
                continue;
            }
            if (preg_grep('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', array_keys($schema->columns), PREG_GREP_INVERT)) {
                continue;
            }
            $class = $this->generateClassName($schema->fullName);
            $classKey = strtolower($class);
            // These names conflict with imports or support classes in the current templates.
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $class) || $this->isReservedKeyword($class)
                || in_array($classKey, ['activerecord', 'activequery', 'activedataprovider', 'base',
                    'baseactiverecord', 'daterange', 'model', 'yii'], true)) {
                continue;
            }
            if (isset($classes[$classKey])) {
                throw new RuntimeException("Tables {$classes[$classKey]} and $name map to the same model class $class.");
            }
            $classes[$classKey] = $name;
            $schemas[$name] = $schema;
        }
        ksort($schemas, SORT_STRING);
        return $this->discoveredSchemas = $schemas;
    }

    public function selectTables(?string $group, ?string $selection): array
    {
        $groups = Module::projectConfig()['modelGroups'] ?? [];
        if ($group !== null && !isset($groups[$group])) {
            throw new RuntimeException("Unknown group $group. Configure an optional model group or use --tables without a group.");
        }
        if ($group === null && $selection === null) {
            return $this->listTables();
        }
        if ($selection === null || $selection === '') {
            $selection = $group === null ? '' : implode(',', $groups[$group]);
        }
        if (trim($selection) === '') {
            throw new RuntimeException('Select at least one table. Use generator/model-list to see eligible tables.');
        }

        $aliases = [];
        foreach ($this->getDiscoveredSchemas() as $name => $schema) {
            foreach ([$name, $schema->name, $schema->fullName] as $alias) {
                $aliases[$alias][$name] = true;
            }
            if ($schema->schemaName !== null && $schema->schemaName !== '') {
                $aliases[$schema->schemaName . '.' . $name][$name] = true;
                $aliases[$schema->schemaName . '.' . $schema->name][$name] = true;
            }
        }
        $tables = [];
        foreach (explode(',', $selection) as $value) {
            $alias = trim($value);
            $matches = array_keys($aliases[$alias] ?? []);
            if (count($matches) !== 1) {
                throw new RuntimeException("Unknown, ineligible, or ambiguous table selection: '$alias'.");
            }
            $name = $matches[0];
            if ($group !== null && !in_array($name, $groups[$group], true)) {
                throw new RuntimeException("Table $name is outside group $group.");
            }
            $this->schemaForTable($name);
            $tables[$name] = $name;
        }
        return array_values($tables);
    }

    protected function generateClassNameResolution($class): string
    {
        return '\\' . $this->modelNamespace . '\\' . $class . '::class';
    }

    public function generateRules($table): array
    {
        $contract = $this->persistenceContract($table);
        $internal = $contract !== null ? [...$table->primaryKey, ...Module::projectConfig()['internalColumns']] : [];
        $includeDeletedScope = $contract['includeDeletedScope'] ?? null;
        $result = [];
        foreach ($table->columns as $column) {
            if (!$column->autoIncrement && !in_array($column->name, $internal, true)
                && is_scalar($column->defaultValue)) {
                $result[] = '[[' . var_export($column->name, true) . "], 'default', 'value' => "
                    . var_export($column->defaultValue, true) . ']';
            }
        }
        foreach (parent::generateRules($table) as $key => $rule) {
            if (is_string($key) && str_starts_with($key, 'enum-')) {
                $name = substr($key, strlen('enum-'));
                if (!in_array($name, $internal, true)) {
                    if (empty($table->columns[$name]->enumValues)) {
                        throw new RuntimeException("Cannot read enum values for {$table->name}.$name.");
                    }
                    $range = implode(', ', array_map(
                        static fn (string $value): string => var_export($value, true),
                        $table->columns[$name]->enumValues
                    ));
                    $result[] = '[' . var_export($name, true) . ", 'in', 'range' => [$range]]";
                }
                continue;
            }
            if (!preg_match("/^\[\[((?:'[a-zA-Z_][a-zA-Z0-9_]*'(?:, )?)+)\], '([a-zA-Z]+)'/", $rule, $matches)) {
                throw new RuntimeException("Unsupported Gii rule on {$table->name}.");
            }
            if ($matches[2] === 'default' && !str_ends_with($rule, ", 'value' => null]")) {
                continue;
            }
            $attributes = explode("', '", trim($matches[1], "'"));
            $editable = array_values(array_diff($attributes, $internal));
            if (!$editable) {
                continue;
            }
            if ($editable !== $attributes && in_array($matches[2], ['exist', 'unique'], true)) {
                throw new RuntimeException("Constraint mixes internal and editable columns on {$table->name}.");
            }
            if ($includeDeletedScope !== null && $matches[2] === 'unique') {
                // Match database uniqueness even when queries hide soft-deleted rows.
                $rule = substr($rule, 0, -1)
                    . ", 'filter' => static fn (\\yii\\db\\ActiveQuery \$query) => \$query->{$includeDeletedScope}()]";
            }
            $result[] = "[['" . implode("', '", $editable) . "']" . substr($rule, strlen('[[' . $matches[1] . ']'));
        }
        return $result;
    }

    /** Check that native Gii validators can resolve each ordinary foreign-key target. */
    private function verifyForeignKeyModels(TableSchema $schema, array $selected): void
    {
        $db = $this->getDbConnection();
        foreach ($schema->foreignKeys as $foreignKey) {
            $target = $db->getTableSchema($foreignKey[0]);
            $class = $this->modelNamespace . '\\' . $this->generateClassName($foreignKey[0]);
            if ($target !== null && (($selected[$class] ?? null) === $target->fullName
                || (is_subclass_of($class, ActiveRecord::class) && $class::getDb() === $db
                    && $class::getTableSchema()?->fullName === $target->fullName))) {
                continue;
            }
            throw new RuntimeException("Generate or select the model for {$foreignKey[0]} with {$schema->name}.");
        }
    }

    /** Render a batch without writing any files. */
    public function renderModels(array $tables, bool $searchOnly = false): array
    {
        $modelRoot = $this->namespacePath($this->modelNamespace);
        $searchRoot = $this->namespacePath($this->searchNamespace);
        $files = [];
        $config = Module::projectConfig();
        $internalColumns = array_fill_keys($config['internalColumns'], true);
        $relations = $searchOnly ? [] : $this->generateRelations();
        $canonical = $searchOnly ? [] : array_map(
            fn (string $table): string => $this->generateClassName($this->schemaForTable($table)->fullName),
            $this->listTables()
        );
        $canonical = [...$canonical, ...($config['additionalRelationModels'] ?? [])];
        $selected = [];
        if (!$searchOnly) {
            foreach ($tables as $table) {
                $selected[$this->modelClassForTable($table)] = $this->schemaForTable($table)->fullName;
            }
        }
        foreach ($tables as $table) {
            $schema = $this->schemaForTable($table);
            $contract = $this->persistenceContract($schema);
            $usesContract = $contract !== null;
            $class = $this->generateClassName($schema->fullName);
            $modelClass = $this->modelNamespace . '\\' . $class;
            if (!$usesContract && is_subclass_of($modelClass, ActiveRecord::class)
                && (new $modelClass())->optimisticLock() !== null) {
                throw new RuntimeException("Model $class has an unsupported optimistic-lock contract.");
            }
            $params = [
                'class' => $class,
                'modelNamespace' => $this->modelNamespace,
                'searchNamespace' => $this->searchNamespace,
            ];
            if ($searchOnly) {
                $hidden = $config['crudResources'][$table]['internalColumns'] ?? [];
                $params['fields'] = array_diff_key($schema->columns, array_fill_keys($hidden, true));
                if ($usesContract) {
                    $params['fields'] = array_diff_key($params['fields'], $internalColumns);
                } else {
                    $params['fields'] = array_filter($params['fields'], static fn ($column): bool =>
                        !in_array($column->type, [Schema::TYPE_JSON, Schema::TYPE_BINARY], true));
                }
                $params['primaryKeys'] = $schema->primaryKey;
                $params['timeZone'] = $config['searchTimeZone'] ?? 'UTC';
                foreach ($params['fields'] as $column) {
                    if (in_array($column->type, [Schema::TYPE_DATE, Schema::TYPE_DATETIME, Schema::TYPE_TIMESTAMP], true)) {
                        if (isset($schema->columns[$column->name . '_from']) || isset($schema->columns[$column->name . '_to'])) {
                            throw new RuntimeException("Date range attributes collide with columns on $table.");
                        }
                        $files['Search support'] ??= $this->dateRangeSupport();
                    }
                }
                $files['Search models']["$searchRoot/{$class}Search.php"] = $this->render('search.php', $params);
                continue;
            }
            if (!$usesContract) {
                $this->verifyForeignKeyModels($schema, $selected);
            }
            $params += [
                'tableName' => $schema->fullName,
                'className' => $class,
                'queryClassName' => $class . 'Query',
                'baseClass' => $contract['modelBaseClass'] ?? ActiveRecord::class,
                'queryBaseClass' => $contract['queryBaseClass'] ?? \yii\db\ActiveQuery::class,
                'properties' => $this->generateProperties($schema),
                'rules' => $this->generateRules($schema),
                'labels' => $this->generateLabels($schema),
                'relations' => array_filter(
                    $relations[$schema->fullName] ?? [],
                    function (array $relation) use ($canonical, $selected, $usesContract): bool {
                        $target = $this->modelNamespace . '\\' . $relation[1];
                        return in_array($relation[1], $canonical, true) && ($usesContract
                            || isset($selected[$target]) || is_subclass_of($target, ActiveRecord::class));
                    }
                ),
            ];
            $files['Base models']["$modelRoot/base/$class.php"] = $this->render('model.php', $params);
            $files['Extended models']["$modelRoot/$class.php"] = $this->render('extended.php', $params);
            $files['Query classes']["$modelRoot/query/{$class}Query.php"] = $this->render('query.php', $params);
        }
        return $files;
    }
}
