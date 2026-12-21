<?php

namespace console\modules\generator\_gii\crud;

use RuntimeException;
use yii\db\ColumnSchema;
use yii\db\Schema;
use yii\gii\generators\crud\Generator as NativeGenerator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;
use yii\validators\DateValidator;
use yii\validators\EmailValidator;
use yii\validators\NumberValidator;
use yii\validators\RangeValidator;
use yii\validators\UrlValidator;

/** Field conventions shared by the project CRUD templates. */
class Generator extends NativeGenerator
{
    private const AUDIT_RELATIONS = ['created_by' => 'createdBy', 'updated_by' => 'updatedBy'];

    public bool $showAuditFields = false;
    public string $formClass = 'crud-form';
    public string $searchTimeZone = 'UTC';
    public ?string $versionField = null;
    public ?string $lockAttribute = null;
    public array $internalColumns = [];
    public ?string $permission = null;
    public array $helpers = [];
    public array $references = [];
    public array $nameAttributes = [];
    public array $numericFields = [];
    public array $fieldHints = [];
    public array $defaultOrders = [];
    public array $fieldInputs = [];
    public bool $disableDelete = false;

    private ?array $resolvedReferences = null;
    private ?array $auditRelations = null;
    private array $resolvedChoices = [];

    public function permissionPrefix(): string
    {
        $prefix = $this->permission ?? lcfirst(StringHelper::basename($this->modelClass));
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_.-]*$/D', $prefix)) {
            throw new RuntimeException('Invalid CRUD permission prefix.');
        }
        return $prefix;
    }

    public function generateModelActionLabel(string $message): string
    {
        $name = Inflector::camel2words(StringHelper::basename($this->modelClass));
        if (!$this->enableI18N) {
            return $this->generateString($message, ['modelClass' => $name]);
        }

        return 'Yii::t(' . var_export($this->messageCategory, true) . ', '
            . var_export($message, true) . ", ['modelClass' => "
            . $this->generateString($name) . '])';
    }

    public function getColumnNames()
    {
        $schema = $this->getTableSchema();
        $primaryKeys = $schema->primaryKey;
        $columns = array_diff(parent::getColumnNames(), $this->internalColumns);
        if ($this->versionField === null) {
            return array_values($columns);
        }

        return array_values(array_filter($columns, static fn (string $name): bool =>
            !in_array($name, $primaryKeys, true) || !$schema->columns[$name]->autoIncrement));
    }

    public function getFormColumnNames(): array
    {
        $model = new $this->modelClass();
        $schema = $this->getTableSchema();
        $attributes = array_intersect($this->getColumnNames(), $model->safeAttributes());
        return array_values(array_filter($attributes, static fn (string $name): bool => !$schema->columns[$name]->autoIncrement));
    }

    public function getGridColumnNames(): array
    {
        $columns = [];
        foreach ($this->getColumnNames() as $name) {
            $columns[] = $name;
            if (count($columns) === 5) {
                break;
            }
        }
        return $columns;
    }

    public function getDisplayColumnNames(): array
    {
        return $this->showAuditFields
            ? [...$this->getColumnNames(), ...array_intersect(
                ['created_at', 'created_by', 'updated_at', 'updated_by'],
                parent::getColumnNames()
            )]
            : $this->getColumnNames();
    }

    public function getAuditRelations(): array
    {
        if (!$this->showAuditFields) {
            return [];
        }
        if ($this->auditRelations === null) {
            $this->auditRelations = [];
            $model = new $this->modelClass();
            foreach (self::AUDIT_RELATIONS as $attribute => $name) {
                $relation = $model->getRelation($name, false);
                if ($relation === null || $relation->multiple) {
                    continue;
                }
                $relatedModel = $relation->modelClass;
                if (isset($relatedModel::getTableSchema()->columns['username'])) {
                    $this->auditRelations[$attribute] = $name;
                }
            }
        }
        return $this->auditRelations;
    }

    public function getAdvancedSearchColumns(): array
    {
        return array_values(array_diff($this->getColumnNames(), $this->getGridFilterColumns()));
    }

    public function getGridFilterColumns(): array
    {
        return array_values(array_diff($this->getGridColumnNames(), array_keys($this->dateRangeColumns())));
    }

    public function getIndexOptionAttributes(): array
    {
        // Date ranges render as date inputs and do not use relation options.
        return $this->getOptionsAttributes(array_diff($this->getColumnNames(), array_keys($this->dateRangeColumns())));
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

    /** Resolve only scalar foreign keys backed by a matching has-one relation. */
    public function getReferences(): array
    {
        if ($this->resolvedReferences !== null) {
            return $this->resolvedReferences;
        }

        $model = new $this->modelClass();
        $columns = $this->getColumnNames();
        $references = [];
        foreach ($this->getTableSchema()->foreignKeys as $foreignKey) {
            $table = array_shift($foreignKey);
            $attribute = key($foreignKey);
            if (count($foreignKey) !== 1 || !in_array($attribute, $columns, true)) {
                continue;
            }

            $config = $this->references[$attribute] ?? [];
            if ($this->versionField === null && $config === []) {
                continue;
            }
            $relationName = $config['relation'] ?? Inflector::variablize(preg_replace('/_id$/', '', $attribute));
            $relation = $model->getRelation($relationName, false);
            $value = $foreignKey[$attribute];
            if ($relation === null || $relation->multiple || $relation->link !== [$value => $attribute]) {
                if ($config !== []) {
                    throw new RuntimeException("Invalid CRUD relation $relationName for {$this->modelClass}::$attribute.");
                }
                continue;
            }

            $relatedModel = $relation->modelClass;
            $relatedSchema = $relatedModel::getTableSchema();
            if ($relatedSchema === null) {
                throw new RuntimeException("Missing table for CRUD relation $relationName.");
            }
            $display = $config['display'] ?? (isset($relatedSchema->columns['title']) ? 'title' : 'name');
            $mode = $config['mode'] ?? 'dropdown';
            if ($relatedSchema->name !== $table && $relatedSchema->fullName !== $table) {
                throw new RuntimeException("The CRUD relation $relationName does not match its foreign key target.");
            }
            if (!isset($relatedSchema->columns[$display])) {
                if ($config !== []) {
                    throw new RuntimeException("Unknown display attribute $display for $relationName.");
                }
                continue;
            }
            if (!in_array($mode, ['dropdown', 'searchable', 'ajax'], true)
                || (($mode === 'ajax' || $this->versionField === null) && empty($config['permission']))) {
                throw new RuntimeException("Invalid input mode or lookup permission for $relationName.");
            }

            $references[$attribute] = $config + [
                'model' => $relatedModel,
                'relation' => $relationName,
                'value' => $value,
                'display' => $display,
                'mode' => $mode,
            ];
        }

        return $this->resolvedReferences = $references;
    }

    public function getReferenceRelations(array $attributes): array
    {
        $references = array_intersect_key($this->getReferences(), array_fill_keys($attributes, true));
        return array_values(array_unique(array_column($references, 'relation')));
    }

    public function getGridRelations(): array
    {
        return $this->getReferenceRelations($this->getGridColumnNames());
    }

    public function getLookupReferences(): array
    {
        return array_filter($this->getReferences(), static fn (array $reference): bool => $reference['mode'] === 'ajax');
    }

    public function getOptionsAttributes(array $attributes): array
    {
        return array_values(array_intersect($attributes, array_keys($this->getReferences())));
    }

    public function optionsExpression(string $attribute): ?string
    {
        if (isset($this->getReferences()[$attribute])) {
            return '$options[' . var_export($attribute, true) . ']';
        }
        if (array_key_exists($attribute, $this->resolvedChoices)) {
            return $this->resolvedChoices[$attribute];
        }
        return $this->resolvedChoices[$attribute] = $this->choiceList($attribute);
    }

    private function choiceList(string $attribute): ?string
    {
        if (isset($this->helpers[$attribute])) {
            return $this->helpers[$attribute];
        }
        if ($this->getTableSchema()->columns[$attribute]->phpType === 'boolean') {
            return '[0 => Yii::t(\'yii\', \'No\'), 1 => Yii::t(\'yii\', \'Yes\')]';
        }
        $values = $this->getTableSchema()->columns[$attribute]->enumValues;
        foreach ((new $this->modelClass())->getValidators() as $validator) {
            if ($validator instanceof RangeValidator && !$validator->not && in_array($attribute, $validator->attributes, true)
                && is_array($validator->range)) {
                $values ??= $validator->range;
            }
        }
        if (!$values) {
            return null;
        }

        $items = [];
        foreach ($values as $value) {
            $items[] = var_export($value, true) . ' => ' . $this->generateString(Inflector::humanize((string) $value));
        }
        return '[' . implode(', ', $items) . ']';
    }

    public function referenceOptionsCode(string $attribute, array $reference): string
    {
        $class = '\\' . $reference['model'];
        $value = var_export($reference['value'], true);
        $display = var_export($reference['display'], true);
        $where = isset($reference['where']) ? '->andWhere(' . var_export($reference['where'], true) . ')' : '';
        if ($reference['mode'] === 'ajax') {
            return "{$class}::find()->select([$display, $value]){$where}->andWhere([$value => \$model->$attribute])"
                . "->indexBy($value)->column()";
        }
        if (is_callable([$reference['model'], 'referenceOptions']) && !isset($reference['where'])) {
            return "$class::referenceOptions()";
        }

        return "{$class}::find()->select([$display, $value]){$where}->orderBy([$display => SORT_ASC, $value => SORT_ASC])"
            . "->indexBy($value)->column()";
    }

    public function defaultOrder(): array
    {
        $order = $this->defaultOrders[StringHelper::basename($this->modelClass)] ?? [];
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
        $auditRelation = $this->getAuditRelations()[$attribute] ?? null;
        if ($auditRelation !== null) {
            return $model . '->' . $auditRelation . '?->username';
        }
        $reference = $this->getReferences()[$attribute] ?? null;
        if ($reference !== null) {
            $value = "{$model}->{$reference['relation']}?->{$reference['display']}";
            if ($this->versionField === null) {
                $permission = var_export($reference['permission'], true);
                return "Yii::\$app->user->can($permission) ? $value : {$model}->$attribute";
            }
            return $value;
        }
        if ($this->getTableSchema()->columns[$attribute]->phpType !== 'boolean'
            && ($options = $this->optionsExpression($attribute)) !== null) {
            return "($options)[{$model}->$attribute] ?? null";
        }

        return null;
    }

    public function generateColumnFormat($column)
    {
        if ($this->showAuditFields && in_array($column->name, ['created_at', 'updated_at'], true)) {
            return 'datetime';
        }
        if ($this->isInteger($column)) {
            return 'integer';
        }

        return match ($column->type) {
            Schema::TYPE_DATE => 'date',
            Schema::TYPE_DATETIME, Schema::TYPE_TIMESTAMP => 'datetime',
            Schema::TYPE_TIME => 'time',
            Schema::TYPE_DECIMAL, Schema::TYPE_MONEY => ['decimal', $column->scale ?? 2],
            Schema::TYPE_FLOAT, Schema::TYPE_DOUBLE => 'decimal',
            // Keep arbitrary URL and email column values as escaped text.
            default => match (parent::generateColumnFormat($column)) {
                'boolean' => 'boolean',
                'ntext' => 'ntext',
                default => 'text',
            },
        };
    }

    public function generateActiveField($attribute)
    {
        $field = "\$form->field(\$model, '$attribute')";
        $column = $this->getTableSchema()->columns[$attribute];
        $input = $this->fieldInputs[$attribute] ?? null;
        $validators = (new $this->modelClass())->getValidators();
        foreach ($validators as $validator) {
            if (!in_array($attribute, $validator->attributes, true)) {
                continue;
            }
            $input ??= match (true) {
                $validator instanceof EmailValidator => 'email',
                $validator instanceof UrlValidator => 'url',
                $validator instanceof DateValidator && $validator->type === DateValidator::TYPE_DATE
                    && $validator->format === 'php:Y-m-d' => 'date',
                $validator instanceof NumberValidator => 'number',
                default => null,
            };
        }
        $options = $this->optionsExpression($attribute);
        $code = match (true) {
            isset($this->fieldInputs[$attribute]) => "{$field}->input(" . var_export($input, true) . ')',
            $column->phpType !== 'boolean' && $options !== null => $this->dropdownCode($attribute, $field),
            $column->type === Schema::TYPE_DATE => "{$field}->input('date')",
            // Persist SQL date/time strings in the format the model expects.
            in_array($column->type, [Schema::TYPE_DATETIME, Schema::TYPE_TIMESTAMP], true)
                => "{$field}->textInput(['placeholder' => 'YYYY-MM-DD HH:MM:SS'])",
            $input === 'number' || $this->isInteger($column) || $this->isDecimal($column)
                => "{$field}->input('number', ['step' => " . var_export($this->numberStep($column), true) . '])',
            $input !== null => "{$field}->input(" . var_export($input, true) . ')',
            $column->phpType === 'string' && preg_match('/^(password|pass|passwd|passcode)$/i', $attribute)
                => "{$field}->textInput(['maxlength' => true])",
            default => parent::generateActiveField($attribute),
        };
        if (isset($this->fieldHints[$attribute])) {
            $code .= '->hint(' . $this->generateString($this->fieldHints[$attribute]) . ')';
        }

        return $code;
    }

    public function generateActiveSearchField($attribute)
    {
        $column = $this->getTableSchema()->columns[$attribute];
        if ($this->optionsExpression($attribute) !== null) {
            return $this->dropdownCode($attribute, "\$form->field(\$model, '$attribute')", true);
        }
        if ($this->isInteger($column) || $this->isDecimal($column)) {
            return "\$form->field(\$model, '$attribute')->input('number', ['step' => "
                . var_export($this->numberStep($column), true) . '])';
        }

        return parent::generateActiveSearchField($attribute);
    }

    public function gridFilterCode(string $attribute): ?string
    {
        $column = $this->getTableSchema()->columns[$attribute];
        if (isset($this->dateRangeColumns()[$attribute])) {
            return 'false';
        }
        $options = $this->optionsExpression($attribute);
        if ($options !== null && !in_array($this->getReferences()[$attribute]['mode'] ?? '', ['searchable', 'ajax'], true)) {
            return $options;
        }
        if ($options !== null) {
            return $this->select2Code($attribute, 'Select2::widget', '$searchModel', true);
        }
        if ($this->isInteger($column) || $this->isDecimal($column)) {
            return "Html::activeInput('number', \$searchModel, '$attribute', ['class' => 'form-control', 'step' => "
                . var_export($this->numberStep($column), true) . '])';
        }

        return null;
    }

    private function dropdownCode(string $attribute, string $field, bool $filter = false): string
    {
        $reference = $this->getReferences()[$attribute] ?? null;
        if (in_array($reference['mode'] ?? '', ['searchable', 'ajax'], true)) {
            return $this->select2Code($attribute, "{$field}->widget", null, $filter);
        }
        $options = $this->optionsExpression($attribute);
        $prompt = $filter || $this->getTableSchema()->columns[$attribute]->allowNull ? ", ['prompt' => '']" : '';
        return "{$field}->dropDownList($options$prompt)";
    }

    private function select2Code(string $attribute, string $widget, ?string $model, bool $filter): string
    {
        $reference = $this->getReferences()[$attribute];
        $options = $this->optionsExpression($attribute);
        $allowClear = $filter || $this->getTableSchema()->columns[$attribute]->allowNull ? 'true' : 'false';
        $lines = $model === null ? [] : ["'model' => $model,", "'attribute' => '$attribute',"];
        $lines[] = "'data' => $options,";
        $lines[] = "'options' => ['placeholder' => Yii::t('backend', 'Select an option')],";
        $lines[] = "'pluginOptions' => [";
        $lines[] = "    'allowClear' => $allowClear,";
        if ($reference['mode'] === 'ajax') {
            $lines[] = "    'minimumInputLength' => 2,";
            $lines[] = "    'ajax' => [";
            $lines[] = "        'url' => Url::to(['lookup', 'attribute' => '$attribute']),";
            $lines[] = "        'dataType' => 'json',";
            $lines[] = "        'delay' => 250,";
            $lines[] = '    ],';
        }
        $lines[] = '],';
        $config = "[\n    " . implode("\n    ", $lines) . "\n]";
        return $model === null ? "$widget(Select2::class, $config)" : "$widget($config)";
    }

    private function isInteger(ColumnSchema $column): bool
    {
        return $column->phpType !== 'boolean'
            && ($column->phpType === 'integer' || in_array($column->name, $this->numericFields, true));
    }

    private function isDecimal(ColumnSchema $column): bool
    {
        return in_array($column->type, [Schema::TYPE_DECIMAL, Schema::TYPE_MONEY, Schema::TYPE_FLOAT, Schema::TYPE_DOUBLE], true);
    }

    private function numberStep(ColumnSchema $column): string
    {
        if ($this->isInteger($column) || $column->scale === 0) {
            return '1';
        }
        return $column->scale === null ? 'any' : '0.' . str_repeat('0', $column->scale - 1) . '1';
    }

    public function generateSearchRules()
    {
        $rules = [];
        foreach ($this->getColumnNames() as $attribute) {
            $column = $this->getTableSchema()->columns[$attribute];
            if (isset($this->dateRangeColumns()[$attribute])) {
                $rules[] = "...DateRange::rules('$attribute')";
                continue;
            }
            $choices = isset($this->getReferences()[$attribute]) ? null : $this->optionsExpression($attribute);
            if ($choices !== null) {
                $rules[] = "['$attribute', 'in', 'range' => array_keys($choices)]";
                continue;
            }
            $validator = match (true) {
                $this->isInteger($column) => 'integer',
                $this->isDecimal($column) => 'number',
                default => 'string',
            };
            $rules[] = "['$attribute', '$validator']";
        }

        return $rules;
    }

    public function generateSearchConditions()
    {
        $conditions = [];
        foreach ($this->getColumnNames() as $attribute) {
            $column = $this->getTableSchema()->columns[$attribute];
            if (isset($this->dateRangeColumns()[$attribute])) {
                $timestamp = $column->type === Schema::TYPE_DATE ? 'false' : 'true';
                $timeZone = var_export($this->searchTimeZone, true);
                $conditions[] = "DateRange::apply(\$query, '$attribute', \$this->{$attribute}_from, \$this->{$attribute}_to, $timestamp, $timeZone);";
                continue;
            }
            $exact = in_array($attribute, $this->modelClass::primaryKey(), true)
                || $column->phpType !== 'string' || $this->isInteger($column) || $this->isDecimal($column)
                || $this->optionsExpression($attribute) !== null;
            $conditions[] = $exact
                ? "\$query->andFilterWhere(['$attribute' => \$this->$attribute]);"
                : "\$query->andFilterWhere(['like', '$attribute', \$this->$attribute]);";
        }

        return $conditions;
    }

    public function dateRangeColumns(): array
    {
        $schema = $this->getTableSchema();
        $columns = array_intersect_key($schema->columns, array_flip($this->getColumnNames()));
        $ranges = array_filter($columns, static fn (ColumnSchema $column): bool => in_array(
            $column->type,
            [Schema::TYPE_DATE, Schema::TYPE_DATETIME, Schema::TYPE_TIMESTAMP],
            true
        ));
        foreach ($ranges as $name => $column) {
            if (isset($schema->columns[$name . '_from']) || isset($schema->columns[$name . '_to'])) {
                throw new RuntimeException("Date range attributes collide with columns on {$schema->name}.");
            }
        }
        return $ranges;
    }

    public function usesSelect2(array $attributes): bool
    {
        $references = array_intersect_key($this->getReferences(), array_fill_keys($attributes, true));
        return array_intersect(['searchable', 'ajax'], array_column($references, 'mode')) !== [];
    }

    public function usesAjax(array $attributes): bool
    {
        return array_intersect($attributes, array_keys($this->getLookupReferences())) !== [];
    }
}
