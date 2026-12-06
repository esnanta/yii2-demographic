<?php

namespace console\components\generator\_gii\model;

use common\base\BaseActiveRecord;
use common\base\BaseQuery;
use Yii;
use yii\db\ActiveRecord;
use yii\gii\CodeFile;
use yii\helpers\Inflector;
use yii\gii\generators\model\Generator as NativeGenerator;

/**
 * Generates schema models while preserving hand-written model and query files.
 */
class Generator extends NativeGenerator
{
    private const TABLES = [
        'religion', 'education', 'occupation', 'nationality', 'income', 'disability',
        'province', 'regency', 'district', 'village',
        'resident', 'family', 'family_member', 'resident_disability', 'marriage', 'deceased',
    ];

    private const INTERNAL = [
        'id', 'uuid', 'created_at', 'created_by', 'updated_at', 'updated_by',
        'is_deleted', 'deleted_at', 'deleted_by', 'verlock',
    ];

    public array $allowedTables = self::TABLES;

    public $ns = 'common\models';
    public $baseClass = BaseActiveRecord::class;
    public $queryNs = 'common\models\query';
    public $queryBaseClass = BaseQuery::class;
    public $generateQuery = true;
    public $useTablePrefix = true;
    public $enableI18N = true;
    public $messageCategory = 'common';

    public function getName()
    {
        return 'Demographic Model Generator';
    }

    public function getDescription()
    {
        return 'Generate a schema base model and create custom model/query files only if missing.';
    }

    public function defaultTemplate()
    {
        return __DIR__ . '/templates';
    }

    public function requiredTemplates()
    {
        return ['model.php', 'model-extended.php', 'query.php'];
    }

    public function stickyAttributes()
    {
        return [];
    }

    public function beforeValidate()
    {
        // Keep project conventions fixed, including when submitted from Gii.
        $this->db = 'db';
        $this->ns = 'common\models';
        $this->baseClass = BaseActiveRecord::class;
        $this->queryNs = 'common\models\query';
        $this->queryBaseClass = BaseQuery::class;
        $this->generateQuery = true;
        $this->queryClass = null;
        $this->useTablePrefix = true;
        $this->useSchemaName = false;
        $this->useClassConstant = true;
        $this->generateRelations = self::RELATIONS_ALL;
        $this->generateRelationsFromCurrentSchema = true;
        $this->generateRelationNameFromDestinationTable = false;
        $this->generateJunctionRelationMode = self::JUNCTION_RELATION_VIA_TABLE;
        $this->standardizeCapitals = false;
        $this->singularize = false;
        $this->enableI18N = true;
        $this->messageCategory = 'common';
        $this->tableName = trim($this->tableName);
        $this->tableNames = null;
        $this->classNames = [];
        $this->modelClass = '';
        foreach ($this->allowedTables as $table) {
            if ($this->tableName === $this->getTablePrefix() . $table) {
                $this->modelClass = Inflector::id2camel($table, '_');
                break;
            }
        }

        return parent::beforeValidate();
    }

    public function validateTableName()
    {
        if ($this->modelClass === '') {
            $this->addError('tableName', 'Select one of the configured tables using its actual database name.');
            return;
        }

        parent::validateTableName();
    }

    protected function generateClassNameResolution($class)
    {
        return '\\common\\models\\' . $class . '::class';
    }

    public function generateRules($table)
    {
        // Preserve native schema validators, excluding database-managed fields.
        $rules = [];
        foreach (parent::generateRules($table) as $rule) {
            if (!preg_match("/^\\[\\[(.*?)\\],\\s*'([^']+)'/", $rule, $matches)) {
                throw new \LogicException('Unexpected native Gii validation rule: ' . $rule);
            }
            preg_match_all("/'([^']+)'/", $matches[1], $attributes);
            $editable = array_values(array_diff($attributes[1], self::INTERNAL));
            if (!$editable) {
                continue;
            }
            if (count($editable) !== count($attributes[1]) && in_array($matches[2], ['unique', 'exist'], true)) {
                throw new \LogicException('Mixed internal/domain constraint requires explicit review.');
            }
            $rule = '[[' . implode(', ', array_map(static fn ($name) => var_export($name, true), $editable)) . ']' . substr($rule, strlen('[[' . $matches[1] . ']'));
            if ($matches[2] === 'unique') {
                // Database uniqueness includes soft-deleted records.
                $rule = substr($rule, 0, -1) . ", 'filter' => static fn (\$query) => \$query->withDeleted()]";
            }
            $rules[] = $rule;
        }

        return $rules;
    }

    protected function generateRelations()
    {
        // Native Gii inspects the entire schema, including non-demographic tables.
        // Its temporary model must not attach demographic persistence behaviors.
        $baseClass = $this->baseClass;
        $this->baseClass = ActiveRecord::class;
        try {
            return parent::generateRelations();
        } finally {
            $this->baseClass = $baseClass;
        }
    }

    /** Validate the structural prerequisites of the shared persistence contract. */
    public static function assertCompatibleSchema(?\yii\db\TableSchema $schema, string $table): void
    {
        if ($schema === null) {
            throw new \RuntimeException('Table does not exist: ' . $table);
        }
        $missing = array_diff(self::INTERNAL, array_keys($schema->columns));
        if ($missing !== []) {
            throw new \RuntimeException('Missing shared foundation columns on ' . $table . ': ' . implode(', ', $missing));
        }
        if ($schema->primaryKey !== ['id'] || !in_array($schema->columns['id']->type, ['integer', 'bigint', 'smallint'], true)) {
            throw new \RuntimeException('Expected a single integer id primary key on ' . $table);
        }
        $version = $schema->columns['verlock'];
        if ($version->type !== 'integer' || $version->allowNull || (string) $version->defaultValue !== '0') {
            throw new \RuntimeException('Expected a non-null integer verlock with default 0 on ' . $table);
        }
        $deleted = $schema->columns['is_deleted'];
        if (!in_array($deleted->type, ['boolean', 'tinyint', 'smallint', 'integer'], true)
            || $deleted->allowNull || !in_array($deleted->defaultValue, [0, '0', false], true)) {
            throw new \RuntimeException('Expected a non-null is_deleted flag with default 0 on ' . $table);
        }
        foreach (['created_by', 'updated_by', 'deleted_by', 'updated_at', 'deleted_at'] as $name) {
            if (!$schema->columns[$name]->allowNull) {
                throw new \RuntimeException('Expected nullable ' . $name . ' on ' . $table);
            }
        }
    }

    public function generate()
    {
        $files = [];
        $relations = $this->generateRelations();
        $db = $this->getDbConnection();
        foreach ($this->getTableNames() as $tableName) {
            $className = $this->generateClassName($tableName);
            $queryClassName = $this->generateQueryClassName($className);
            $schema = $db->getTableSchema($tableName);
            self::assertCompatibleSchema($schema, $tableName);
            $params = [
                'tableName' => $tableName,
                'className' => $className,
                'queryClassName' => $queryClassName,
                'properties' => $this->generateProperties($schema),
                'rules' => $this->generateRules($schema),
                'labels' => $this->generateLabels($schema),
                'relations' => $relations[$tableName] ?? [],
            ];
            $root = Yii::getAlias('@common/models');
            $files[] = new CodeFile($root . '/base/' . $className . '.php', $this->render('model.php', $params));

            foreach ([
                $root . '/' . $className . '.php' => 'model-extended.php',
                $root . '/query/' . $queryClassName . '.php' => 'query.php',
            ] as $path => $template) {
                if (!file_exists($path) && !is_link($path)) {
                    $files[] = new CodeFile($path, $this->render($template, $params));
                }
            }
        }

        return $files;
    }
}
