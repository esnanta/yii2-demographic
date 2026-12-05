<?php

namespace console\components\generator\_gii\crud;

use yii\db\Schema;
use yii\gii\generators\crud\Generator as NativeGenerator;

/**
 * Shared CRUD field conventions for demographic models.
 */
class Generator extends NativeGenerator
{
    public const INTERNAL = [
        'id', 'uuid', 'created_at', 'created_by', 'updated_at', 'updated_by',
        'is_deleted', 'deleted_at', 'deleted_by', 'verlock',
    ];

    public bool $showAuditFields = false;

    private const AUDIT_FIELDS = ['created_at', 'created_by', 'updated_at', 'updated_by'];

    private const AUDIT_RELATIONS = [
        'created_by' => 'createdBy',
        'updated_by' => 'updatedBy',
    ];

    public array $helpers = [];
    public array $references = [];
    public array $gridProfiles = [];
    public array $nameAttributes = [];
    public array $numericFields = [];
    public array $fieldHints = [];
    public array $defaultOrders = [];

    /** Generate a runtime-translated model name within an action label. */
    public function generateModelActionLabel(string $message): string
    {
        $name = \yii\helpers\Inflector::camel2words(\yii\helpers\StringHelper::basename($this->modelClass));
        if (!$this->enableI18N) {
            return $this->generateString($message, ['modelClass' => $name]);
        }

        return 'Yii::t(' . var_export($this->messageCategory, true) . ', '
            . var_export($message, true) . ", ['modelClass' => "
            . $this->generateString($name) . '])';
    }

    public function getColumnNames()
    {
        return array_values(array_diff(parent::getColumnNames(), self::INTERNAL));
    }

    /** Concise listing columns; all domain fields remain searchable and visible in detail. */
    public function getGridColumnNames(): array
    {
        $profiles = $this->gridProfiles;
        $name = \yii\helpers\StringHelper::basename($this->modelClass);
        $columns = $this->getColumnNames();

        return isset($profiles[$name])
            ? array_values(array_intersect($profiles[$name], $columns))
            : $columns;
    }

    /** Detail-view columns include the optional master audit fields. */
    public function getDisplayColumnNames(): array
    {
        $columns = $this->getColumnNames();
        if ($this->showAuditFields) {
            $columns = array_merge($columns, array_intersect(self::AUDIT_FIELDS, parent::getColumnNames()));
        }
        return $columns;
    }

    public function isAuditDisplayColumn(string $attribute): bool
    {
        return $this->showAuditFields && in_array($attribute, self::AUDIT_FIELDS, true);
    }

    public function generateColumnFormat($column)
    {
        if ($this->isAuditDisplayColumn($column->name) && in_array($column->name, ['created_at', 'updated_at'], true)) {
            return 'datetime';
        }
        if (in_array($column->name, $this->numericFields, true)) {
            return 'integer';
        }
        return parent::generateColumnFormat($column);
    }

    public function getNameAttribute()
    {
        foreach ($this->nameAttributes as $name) {
            if (in_array($name, $this->getColumnNames(), true)) {
                return $name;
            }
        }

        return parent::getNameAttribute();
    }

    public function getReferenceRelations(): array
    {
        $relations = [];
        foreach ($this->getColumnNames() as $attribute) {
            if (isset($this->references[$attribute])) {
                $relations[] = $this->references[$attribute][1];
            }
        }

        return $relations;
    }

    public function optionsExpression(string $attribute): ?string
    {
        if (isset($this->helpers[$attribute])) {
            return '\\common\\helpers\\' . $this->helpers[$attribute] . '::getList()';
        }

        if (isset($this->references[$attribute])) {
            return '$options[' . var_export($attribute, true) . ']';
        }

        return null;
    }

    public function referenceOptionsCode(): string
    {
        $lines = ['$options = [];'];
        $loaded = [];
        foreach ($this->getColumnNames() as $attribute) {
            if (!isset($this->references[$attribute])) {
                continue;
            }
            [$class] = $this->references[$attribute];
            $target = '$options[' . var_export($attribute, true) . ']';
            $lines[] = $target . ' = ' . ($loaded[$class] ?? ('\\common\\models\\' . $class . '::referenceOptions()')) . ';';
            $loaded[$class] = $target;
        }

        return implode("\n        ", $lines);
    }

    public function defaultOrder(): array
    {
        $name = \yii\helpers\StringHelper::basename($this->modelClass);
        $order = $this->defaultOrders[$name] ?? [];
        if (!$order && in_array($this->getNameAttribute(), $this->getColumnNames(), true)) {
            $order[$this->getNameAttribute()] = SORT_ASC;
        }
        foreach ($this->modelClass::primaryKey() as $pk) {
            $order[$pk] ??= SORT_ASC;
        }
        return $order;
    }

    public function valueExpression(string $attribute, string $model = '$model'): ?string
    {
        if ($this->isAuditDisplayColumn($attribute) && isset(self::AUDIT_RELATIONS[$attribute])) {
            return $model . '->' . self::AUDIT_RELATIONS[$attribute] . '?->username';
        }

        if (isset($this->helpers[$attribute])) {
            return $model . '->' . $attribute . ' === null ? null : \\common\\helpers\\'
                . $this->helpers[$attribute] . '::getLabel((int) ' . $model . '->' . $attribute . ')';
        }

        if (isset($this->references[$attribute])) {
            [, $relation, $label] = $this->references[$attribute];
            return $model . '->' . $relation . '?->' . $label;
        }

        return null;
    }

    public function generateActiveField($attribute)
    {
        if (in_array($attribute, $this->numericFields, true)) {
            return "\$form->field(\$model, '$attribute')->textInput(['inputmode' => 'numeric', 'pattern' => '[0-9]*'])"
                . (isset($this->fieldHints[$attribute]) ? "->hint(\\Yii::t('common', " . var_export($this->fieldHints[$attribute], true) . "))" : '');
        }
        $options = $this->optionsExpression($attribute);
        if ($options !== null) {
            return "\$form->field(\$model, '$attribute')->dropDownList($options, ['prompt' => ''])";
        }
        if ($this->getTableSchema()->columns[$attribute]->type === Schema::TYPE_DATE) {
            return "\$form->field(\$model, '$attribute')->input('date')";
        }

        return parent::generateActiveField($attribute);
    }

    public function generateActiveSearchField($attribute)
    {
        if (in_array($attribute, $this->numericFields, true)) {
            return "\$form->field(\$model, '$attribute')->textInput(['inputmode' => 'numeric', 'pattern' => '[0-9]*'])";
        }
        return $this->optionsExpression($attribute) !== null || $this->getTableSchema()->columns[$attribute]->type === Schema::TYPE_DATE
            ? $this->generateActiveField($attribute)
            : parent::generateActiveSearchField($attribute);
    }

    public function generateSearchRules()
    {
        $rules = [];
        foreach ($this->getColumnNames() as $attribute) {
            $column = $this->getTableSchema()->columns[$attribute];
            if ($column->type === Schema::TYPE_DATE) {
                $rules[] = "[['$attribute'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true]";
            } elseif (isset($this->references[$attribute])) {
                $rules[] = "[['$attribute'], 'integer', 'min' => 1]";
            } elseif (in_array($attribute, $this->numericFields, true)) {
                $rules[] = "[['$attribute'], 'integer', 'min' => 0, 'max' => PHP_INT_MAX]";
            } else {
                $validator = $column->phpType === 'integer' ? 'integer' : 'string';
                $rules[] = "[['$attribute'], '$validator']";
            }
            if (isset($this->helpers[$attribute])) {
                $rules[] = "[['$attribute'], 'in', 'range' => array_keys(" . $this->optionsExpression($attribute) . ')]';
            }
        }

        return $rules;
    }

    public function generateSearchConditions()
    {
        $conditions = [];
        foreach ($this->getColumnNames() as $attribute) {
            $column = $this->getTableSchema()->columns[$attribute];
            $exact = $column->phpType !== 'string' || $column->type === Schema::TYPE_DATE
                || isset($this->references[$attribute]) || isset($this->helpers[$attribute])
                || in_array($attribute, $this->numericFields, true);
            $conditions[] = $exact
                ? "\$query->andFilterWhere(['$attribute' => \$this->$attribute]);"
                : "\$query->andFilterWhere(['like', '$attribute', \$this->$attribute]);";
        }

        return $conditions;
    }
}
