<?php

namespace console\modules\generator\_gii\model;

use console\modules\generator\Module;
use RuntimeException;
use Yii;
use yii\db\Schema;
use yii\db\TableSchema;
use yii\gii\generators\model\Generator as NativeGenerator;

/** Project Gii adapter. Rendering works before the shared persistence classes are installed. */
final class Generator extends NativeGenerator
{
    public const FOUNDATION = 'common\\base\\BaseActiveRecord';
    public const QUERY_FOUNDATION = 'common\\base\\BaseQuery';

    public $useTablePrefix = true;

    private ?array $eligibleSchemas = null;

    public static function dateRangeSupport(): array
    {
        $source = file_get_contents(__DIR__ . '/templates/DateRange.php');
        if ($source === false) {
            throw new RuntimeException('Unable to read the project date range template.');
        }
        return [Yii::getAlias('@backend/models/search/DateRange.php') => $source];
    }

    public function listTables(): array
    {
        return array_keys($this->getEligibleSchemas());
    }

    /** @return array<string, TableSchema> Eligible schemas keyed by logical table name. */
    private function getEligibleSchemas(): array
    {
        if ($this->eligibleSchemas !== null) {
            return $this->eligibleSchemas;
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
            try {
                self::assertCompatibleSchema($schema, $name);
            } catch (RuntimeException) {
                continue;
            }
            $class = $this->generateClassName($schema->fullName);
            $classKey = strtolower($class);
            // These names conflict with imports or support classes in the current templates.
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $class) || $this->isReservedKeyword($class)
                || in_array($classKey, ['activequery', 'activedataprovider', 'base', 'baseactiverecord', 'daterange', 'model', 'yii'], true)) {
                continue;
            }
            if (isset($classes[$classKey])) {
                throw new RuntimeException("Tables {$classes[$classKey]} and $name map to the same model class $class.");
            }
            $classes[$classKey] = $name;
            $schemas[$name] = $schema;
        }
        ksort($schemas, SORT_STRING);
        return $this->eligibleSchemas = $schemas;
    }

    public function selectTables(?string $group, string $selection): array
    {
        $groups = Module::projectConfig()['modelGroups'] ?? [];
        if ($group !== null && !isset($groups[$group])) {
            throw new RuntimeException("Unknown group $group. Configure an optional model group or use --tables without a group.");
        }
        if ($selection === '') {
            $selection = $group === null ? '' : implode(',', $groups[$group]);
        }
        if (trim($selection) === '') {
            throw new RuntimeException('Select at least one table. Use generator/model-list to see eligible tables.');
        }

        $aliases = [];
        foreach ($this->getEligibleSchemas() as $name => $schema) {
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
            $tables[$name] = $name;
        }
        return array_values($tables);
    }

    public static function assertCompatibleSchema(?TableSchema $schema, string $table): void
    {
        if ($schema === null) {
            throw new RuntimeException("Missing table $table. Apply the project schema first.");
        }
        $config = Module::projectConfig();
        $missing = array_diff($config['internalColumns'], array_keys($schema->columns));
        if ($missing) {
            throw new RuntimeException("Missing internal columns on $table.");
        }
        $id = $schema->columns['id'] ?? null;
        $stringKeySize = $config['stringPrimaryKeys'][$table] ?? null;
        $validId = $id && !$id->allowNull && ($stringKeySize !== null
            ? $id->type === 'string' && $id->size === $stringKeySize && !$id->autoIncrement
            : in_array($id->type, ['integer', 'bigint', 'smallint'], true) && $id->autoIncrement);
        if ($schema->primaryKey !== ['id'] || !$validId) {
            throw new RuntimeException("Unexpected primary key contract on $table.");
        }
        $version = $schema->columns['verlock'];
        $deleted = $schema->columns['is_deleted'];
        if (!in_array($version->type, ['integer', 'bigint', 'smallint'], true)
            || $version->allowNull || !in_array($version->defaultValue, [0, '0'], true)
            || !in_array($deleted->type, ['boolean', 'tinyint', 'smallint', 'integer'], true)
            || $deleted->allowNull || !in_array($deleted->defaultValue, [false, 0, '0'], true)) {
            throw new RuntimeException("Invalid verlock or is_deleted contract on $table.");
        }
        if ($schema->columns['created_at']->allowNull) {
            throw new RuntimeException("Expected a non-null created_at on $table.");
        }
        foreach (['created_by', 'updated_at', 'updated_by', 'deleted_at', 'deleted_by'] as $attribute) {
            if (!$schema->columns[$attribute]->allowNull) {
                throw new RuntimeException("Expected nullable $attribute on $table.");
            }
        }
        if ($schema->columns['uuid']->allowNull || $schema->columns['uuid']->size !== 36) {
            throw new RuntimeException("Expected a non-null UUID column on $table.");
        }
    }

    protected function generateClassNameResolution($class): string
    {
        return '\\common\\models\\' . $class . '::class';
    }

    public function generateRules($table): array
    {
        $internal = ['id', ...Module::projectConfig()['internalColumns']];
        $result = [];
        foreach ($table->columns as $column) {
            if (!$column->autoIncrement && !in_array($column->name, $internal, true)
                && is_scalar($column->defaultValue)) {
                $result[] = '[[' . var_export($column->name, true) . "], 'default', 'value' => "
                    . var_export($column->defaultValue, true) . ']';
            }
        }
        foreach (parent::generateRules($table) as $rule) {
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
            if ($matches[2] === 'unique') {
                // Match database uniqueness even when queries hide soft-deleted rows.
                $rule = substr($rule, 0, -1)
                    . ", 'filter' => static fn (\\yii\\db\\ActiveQuery \$query) => \$query->withDeleted()]";
            }
            $result[] = "[['" . implode("', '", $editable) . "']" . substr($rule, strlen('[[' . $matches[1] . ']'));
        }
        return $result;
    }

    /** Render a batch without writing any files. */
    public function renderModels(array $tables, bool $searchOnly = false): array
    {
        $modelRoot = Yii::getAlias('@common/models');
        $searchRoot = Yii::getAlias('@backend/models/search');
        $eligible = $this->getEligibleSchemas();
        if (array_diff($tables, array_keys($eligible))) {
            throw new RuntimeException('Selection contains an ineligible table.');
        }

        $files = [];
        $config = Module::projectConfig();
        $internalColumns = array_fill_keys($config['internalColumns'], true);
        $relations = $searchOnly ? [] : $this->generateRelations();
        $canonical = array_map(
            fn (TableSchema $schema): string => $this->generateClassName($schema->fullName),
            $eligible
        );
        $canonical = [...$canonical, ...($config['additionalRelationModels'] ?? [])];
        foreach ($tables as $table) {
            $schema = $eligible[$table];
            $class = $this->generateClassName($schema->fullName);
            $params = ['class' => $class];
            if ($searchOnly) {
                $params['fields'] = array_diff_key($schema->columns, $internalColumns);
                $params['timeZone'] = $config['searchTimeZone'] ?? 'UTC';
                foreach ($params['fields'] as $column) {
                    if (in_array($column->type, [Schema::TYPE_DATE, Schema::TYPE_DATETIME, Schema::TYPE_TIMESTAMP], true)) {
                        $files['Search support'] ??= self::dateRangeSupport();
                        break;
                    }
                }
                $files['Search models']["$searchRoot/{$class}Search.php"] = $this->render('search.php', $params);
                continue;
            }
            $params += [
                'tableName' => $schema->fullName,
                'className' => $class,
                'queryClassName' => $class . 'Query',
                'properties' => $this->generateProperties($schema),
                'rules' => $this->generateRules($schema),
                'labels' => $this->generateLabels($schema),
                'relations' => array_filter(
                    $relations[$schema->fullName] ?? [],
                    static fn (array $relation): bool => in_array($relation[1], $canonical, true)
                ),
            ];
            $files['Base models']["$modelRoot/base/$class.php"] = $this->render('model.php', $params);
            $files['Extended models']["$modelRoot/$class.php"] = $this->render('extended.php', $params);
            $files['Query classes']["$modelRoot/query/{$class}Query.php"] = $this->render('query.php', $params);
        }
        return $files;
    }
}
