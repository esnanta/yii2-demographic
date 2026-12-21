<?php

namespace console\modules\generator\_gii\model;

use console\modules\generator\Module;
use RuntimeException;
use Yii;
use yii\db\Schema;
use yii\db\TableSchema;
use yii\gii\generators\model\Generator as NativeGenerator;
use yii\helpers\Inflector;

/** Project Gii adapter. Rendering works before the shared persistence classes are installed. */
final class Generator extends NativeGenerator
{
    public const FOUNDATION = 'common\\base\\BaseActiveRecord';
    public const QUERY_FOUNDATION = 'common\\base\\BaseQuery';

    public $useTablePrefix = true;

    public static function groups(): array
    {
        return Module::projectConfig()['modelGroups'];
    }

    public static function dateRangeSupport(): array
    {
        $source = file_get_contents(__DIR__ . '/templates/DateRange.php');
        if ($source === false) {
            throw new RuntimeException('Unable to read the project date range template.');
        }
        return [Yii::getAlias('@backend/models/search/DateRange.php') => $source];
    }

    public function selectTables(?string $group, string $selection): array
    {
        $groups = self::groups();
        if ($group !== null && !isset($groups[$group])) {
            throw new RuntimeException("Unknown group $group.");
        }
        $allowed = $group === null ? array_merge(...array_values($groups)) : $groups[$group];
        if ($selection === '') {
            return $allowed;
        }
        $prefix = $this->getDbConnection()->tablePrefix;
        $tables = [];
        foreach (explode(',', $selection) as $name) {
            $name = trim($name);
            if ($prefix !== '' && str_starts_with($name, $prefix)) {
                $name = substr($name, strlen($prefix));
            }
            if (!in_array($name, $allowed, true)) {
                throw new RuntimeException('Selection contains an unconfigured project table.');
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
        $db = $this->getDbConnection();
        if (array_diff($tables, $this->selectTables(null, ''))) {
            throw new RuntimeException('Selection contains an unconfigured project table.');
        }
        if (!preg_match('/^[a-zA-Z0-9_]*$/D', $db->tablePrefix)) {
            throw new RuntimeException('Unsupported table prefix for Gii.');
        }
        $modelRoot = Yii::getAlias('@common/models');
        $searchRoot = Yii::getAlias('@backend/models/search');
        $schemas = [];
        foreach ($tables as $table) {
            $schema = $db->getTableSchema('{{%' . $table . '}}', true);
            self::assertCompatibleSchema($schema, $table);
            $schemas[$table] = $schema;
        }

        $files = [];
        $config = Module::projectConfig();
        $internalColumns = array_fill_keys($config['internalColumns'], true);
        $relations = $searchOnly ? [] : $this->generateRelations();
        $canonical = array_map(
            static fn (string $table): string => Inflector::id2camel($table, '_'),
            $this->selectTables(null, '')
        );
        $canonical = [...$canonical, ...($config['additionalRelationModels'] ?? [])];
        foreach ($schemas as $table => $schema) {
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
