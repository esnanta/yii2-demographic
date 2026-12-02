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

    /** Detail-view columns; grid, form and search columns remain unchanged. */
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
        foreach ($this->getColumnNames() as $attribute) {
            if (!isset(self::REFERENCES[$attribute])) {
                continue;
            }
            [$class, , $label] = self::REFERENCES[$attribute];
            $lines[] = '$options[' . var_export($attribute, true) . '] = \yii\helpers\ArrayHelper::map('
                . '\\common\\models\\' . $class . '::find()->orderBy(['
                . var_export($label, true) . ' => SORT_ASC, \'id\' => SORT_ASC])->all(), \'id\', '
                . var_export($label, true) . ');';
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
        return $this->optionsExpression($attribute) !== null
            ? $this->generateActiveField($attribute)
            : parent::generateActiveSearchField($attribute);
    }

    public function generateSearchRules()
    {
        $rules = [];
        foreach ($this->getColumnNames() as $attribute) {
            $column = $this->getTableSchema()->columns[$attribute];
            $validator = $column->phpType === 'integer' ? 'integer' : 'string';
            $rules[] = "[['$attribute'], '$validator']";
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
            $exact = $column->phpType !== 'string' || $column->type === Schema::TYPE_DATE;
            $conditions[] = $exact
                ? "\$query->andFilterWhere(['$attribute' => \$this->$attribute]);"
                : "\$query->andFilterWhere(['like', '$attribute', \$this->$attribute]);";
        }

        return $conditions;
    }
}
