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
        'is_deleted', 'deleted_at', 'deleted_by',
    ];

    public bool $showAuditFields = false;

    private const AUDIT_FIELDS = ['created_at', 'created_by', 'updated_at', 'updated_by'];

    private const AUDIT_RELATIONS = [
        'created_by' => 'createdBy',
        'updated_by' => 'updatedBy',
    ];

    private const HELPERS = [
        'sex_code' => 'SexCodeHelper',
        'blood_type' => 'BloodTypeHelper',
        'marital_status' => 'MaritalStatusHelper',
        'life_status' => 'LifeStatusHelper',
        'family_relationship' => 'FamilyRelationshipHelper',
    ];

    private const REFERENCES = [
        'religion_id' => ['Religion', 'religion', 'title'],
        'education_id' => ['Education', 'education', 'title'],
        'occupation_id' => ['Occupation', 'occupation', 'title'],
        'income_id' => ['Income', 'income', 'title'],
        'nationality_id' => ['Nationality', 'nationality', 'title'],
        'province_id' => ['Province', 'province', 'title'],
        'regency_id' => ['Regency', 'regency', 'title'],
        'district_id' => ['District', 'district', 'title'],
        'village_id' => ['Village', 'village', 'title'],
        'family_id' => ['Family', 'family', 'family_register_number'],
        'resident_id' => ['Resident', 'resident', 'resident_name'],
        'groom_id' => ['Resident', 'groom', 'resident_name'],
        'bride_id' => ['Resident', 'bride', 'resident_name'],
        'disability_id' => ['Disability', 'disability', 'title'],
        'head_id' => ['Resident', 'head', 'resident_name'],
    ];

    public function getColumnNames()
    {
        return array_values(array_diff(parent::getColumnNames(), self::INTERNAL));
    }

    /** Concise listing columns; all domain fields remain searchable and visible in detail. */
    public function getGridColumnNames(): array
    {
        $profiles = [
            'Resident' => ['resident_name', 'identity_number', 'sex_code', 'birth_date', 'marital_status', 'life_status'],
            'Family' => ['family_register_number', 'head_id', 'address', 'village_id'],
            'FamilyMember' => ['family_id', 'resident_id', 'family_relationship', 'start_date', 'end_date'],
            'ResidentDisability' => ['resident_id', 'disability_id'],
            'Marriage' => ['groom_name', 'bride_name', 'marriage_date', 'divorce_date'],
            'Deceased' => ['resident_id', 'death_date', 'burial_date', 'burial_place'],
        ];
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
        if (in_array($column->name, ['min_amount', 'max_amount'], true)) {
            return 'integer';
        }
        return parent::generateColumnFormat($column);
    }

    public function getNameAttribute()
    {
        foreach (['title', 'resident_name', 'family_register_number'] as $name) {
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
            if (isset(self::REFERENCES[$attribute])) {
                $relations[] = self::REFERENCES[$attribute][1];
            }
        }

        return $relations;
    }

    public function optionsExpression(string $attribute): ?string
    {
        if (isset(self::HELPERS[$attribute])) {
            return '\\common\\helpers\\' . self::HELPERS[$attribute] . '::getList()';
        }

        if (isset(self::REFERENCES[$attribute])) {
            return '$options[' . var_export($attribute, true) . ']';
        }

        return null;
    }

    public function referenceOptionsCode(): string
    {
        $lines = ['$options = [];'];
        $loaded = [];
        foreach ($this->getColumnNames() as $attribute) {
            if (!isset(self::REFERENCES[$attribute])) {
                continue;
            }
            [$class, , $label] = self::REFERENCES[$attribute];
            $key = $class . ':' . $label;
            $target = '$options[' . var_export($attribute, true) . ']';
            if (isset($loaded[$key])) {
                $lines[] = $target . ' = ' . $loaded[$key] . ';';
                continue;
            }
            $loaded[$key] = $target;
            $query = '\\common\\models\\' . $class . '::find()->select(['
                . var_export($label, true) . ', \'id\'])->orderBy(['
                . var_export($class === 'Income' ? 'min_amount' : $label, true)
                . ' => SORT_ASC, \'id\' => SORT_ASC])';
            if ($class === 'Family') {
                $lines[] = $target . ' = \\yii\\helpers\\ArrayHelper::map(' . $query
                    . '->asArray()->all(), \'id\', static fn ($row) => $row[\'family_register_number\'] ?: \'#\'.$row[\'id\']);';
            } else {
                $lines[] = $target . ' = ' . $query . '->indexBy(\'id\')->column();';
            }
        }

        return implode("\n        ", $lines);
    }

    public function valueExpression(string $attribute, string $model = '$model'): ?string
    {
        if ($this->isAuditDisplayColumn($attribute) && isset(self::AUDIT_RELATIONS[$attribute])) {
            return $model . '->' . self::AUDIT_RELATIONS[$attribute] . '?->username';
        }

        if (isset(self::HELPERS[$attribute])) {
            return $model . '->' . $attribute . ' === null ? null : \\common\\helpers\\'
                . self::HELPERS[$attribute] . '::getLabel((int) ' . $model . '->' . $attribute . ')';
        }

        if (isset(self::REFERENCES[$attribute])) {
            [, $relation, $label] = self::REFERENCES[$attribute];
            return $model . '->' . $relation . '?->' . $label;
        }

        return null;
    }

    public function generateActiveField($attribute)
    {
        if (in_array($attribute, ['min_amount', 'max_amount'], true)) {
            return "\$form->field(\$model, '$attribute')->textInput(['inputmode' => 'numeric', 'pattern' => '[0-9]*'])"
                . ($attribute === 'max_amount' ? "->hint(\\Yii::t('common', 'Leave empty for no upper limit.'))" : '');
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
        if (in_array($attribute, ['min_amount', 'max_amount'], true)) {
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
            } elseif (isset(self::REFERENCES[$attribute])) {
                $rules[] = "[['$attribute'], 'integer', 'min' => 1]";
            } elseif (in_array($attribute, ['min_amount', 'max_amount'], true)) {
                $rules[] = "[['$attribute'], 'integer', 'min' => 0, 'max' => PHP_INT_MAX]";
            } else {
                $validator = $column->phpType === 'integer' ? 'integer' : 'string';
                $rules[] = "[['$attribute'], '$validator']";
            }
            if (isset(self::HELPERS[$attribute])) {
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
                || isset(self::REFERENCES[$attribute]) || isset(self::HELPERS[$attribute])
                || in_array($attribute, ['min_amount', 'max_amount'], true);
            $conditions[] = $exact
                ? "\$query->andFilterWhere(['$attribute' => \$this->$attribute]);"
                : "\$query->andFilterWhere(['like', '$attribute', \$this->$attribute]);";
        }

        return $conditions;
    }
}
