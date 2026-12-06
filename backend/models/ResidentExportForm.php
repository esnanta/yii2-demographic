<?php

namespace backend\models;

use backend\models\search\ResidentSearch;
use common\models\query\ResidentQuery;
use Yii;
use yii\base\InvalidConfigException;
use yii\base\Model;

/** Input, resource budget and bounded query for Resident XLSX exports. */
final class ResidentExportForm extends Model
{
    public const PRIMARY_FIELDS = [
        'resident_name' => 200,
        'birth_place' => 100,
        'father_name' => 150,
        'mother_name' => 150,
        'identity_number' => 16,
        'birth_date' => 10,
    ];

    public const COLUMNS = [
        'resident_name', 'identity_number', 'sex_code', 'birth_place', 'birth_date',
        'blood_type', 'religion_id', 'education_id', 'occupation_id', 'income_id',
        'marital_status', 'life_status', 'nationality_id', 'father_name', 'mother_name',
        'passport_number', 'stay_permit_number', 'notes',
    ];

    private const OPTIONAL_FILTERS = [
        'sex_code', 'blood_type', 'religion_id',
        'education_id', 'occupation_id', 'income_id', 'marital_status', 'life_status',
        'nationality_id',
    ];

    public const RELATIONS = [
        'religion_id' => 'religion', 'education_id' => 'education',
        'occupation_id' => 'occupation', 'income_id' => 'income',
        'nationality_id' => 'nationality',
    ];

    public $primaryField;
    public $rangeStart;
    public $rangeEnd;
    public $selectedColumns = ['resident_name', 'sex_code', 'birth_place', 'birth_date'];
    public $sex_code;
    public $blood_type;
    public $religion_id;
    public $education_id;
    public $occupation_id;
    public $income_id;
    public $marital_status;
    public $life_status;
    public $nationality_id;

    public function attributeLabels(): array
    {
        return array_merge((new \common\models\Resident())->attributeLabels(), [
            'primaryField' => Yii::t('backend', 'Primary filter'),
            'rangeStart' => Yii::t('backend', 'Range start'),
            'rangeEnd' => Yii::t('backend', 'Range end'),
            'selectedColumns' => Yii::t('backend', 'Excel columns'),
        ]);
    }

    public function rules(): array
    {
        $optionalRules = [];
        foreach ((new ResidentSearch())->rules() as $rule) {
            $attributes = array_intersect((array) $rule[0], self::OPTIONAL_FILTERS);
            if ($attributes !== []) {
                $rule[0] = array_values($attributes);
                $optionalRules[] = $rule;
            }
        }

        return array_merge([
            [['primaryField', 'rangeStart', 'rangeEnd', ...self::OPTIONAL_FILTERS], 'validateScalar', 'skipOnEmpty' => false],
            [['rangeStart', 'rangeEnd'], 'filter', 'filter' => static fn ($value) => is_string($value) ? trim($value) : $value],
            [['primaryField', 'rangeStart', 'rangeEnd'], 'required'],
            ['primaryField', 'in', 'range' => array_keys(self::PRIMARY_FIELDS), 'strict' => true],
            [['rangeStart', 'rangeEnd'], 'validateEndpoint'],
            ['rangeEnd', 'validateRangeOrder'],
            ['selectedColumns', 'validateColumns', 'skipOnEmpty' => false],
        ], $optionalRules);
    }

    public function load($data, $formName = null): bool
    {
        $scope = $formName ?? $this->formName();
        $input = $scope === '' ? $data : ($data[$scope] ?? null);
        if (!is_array($input)) {
            return false;
        }
        // A submitted form without checkboxes must not retain the initial defaults.
        $this->selectedColumns = [];
        return parent::load($data, $formName);
    }

    public function sanitizeForDisplay(): void
    {
        foreach (['primaryField', 'rangeStart', 'rangeEnd', ...self::OPTIONAL_FILTERS] as $attribute) {
            if (!is_string($this->$attribute) && !is_int($this->$attribute)) {
                $this->$attribute = null;
            }
        }
        $this->selectedColumns = is_array($this->selectedColumns)
            ? array_values(array_filter($this->selectedColumns, static fn ($column) => is_string($column) && in_array($column, self::COLUMNS, true)))
            : [];
    }

    public function validateScalar(string $attribute): void
    {
        $value = $this->$attribute;
        if ($value !== null && !is_string($value) && !is_int($value)) {
            $this->addError($attribute, Yii::t('backend', 'Invalid export filter.'));
        }
    }

    public function validateEndpoint(string $attribute): void
    {
        $value = $this->$attribute;
        $field = $this->primaryField;
        $valid = is_string($value) && is_string($field)
            && isset(self::PRIMARY_FIELDS[$field])
            && mb_strlen($value) <= self::PRIMARY_FIELDS[$field];
        if ($valid && $field === 'identity_number') {
            $valid = preg_match('/\A[0-9]{16}\z/', $value) === 1;
        }
        if ($valid && $field === 'birth_date') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $valid = $date !== false && $date->format('Y-m-d') === $value
                && substr($value, 0, 4) !== '0000';
        }
        if (!$valid) {
            $this->addError($attribute, Yii::t('backend', 'Invalid export range value.'));
        }
    }

    public function validateRangeOrder(string $attribute): void
    {
        if ($this->hasErrors('primaryField') || $this->hasErrors('rangeStart')) {
            return;
        }
        if (in_array($this->primaryField, ['identity_number', 'birth_date'], true)) {
            $ordered = strcmp($this->rangeStart, $this->rangeEnd) <= 0;
        } else {
            // Compare using the actual column collation, not PHP byte order.
            $db = \common\models\Resident::getDb();
            $table = $db->schema->getRawTableName(\common\models\Resident::tableName());
            $collation = $db->createCommand(
                'SELECT COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
                [':table' => $table, ':column' => $this->primaryField]
            )->queryScalar();
            if (!is_string($collation) || !preg_match('/\A[a-zA-Z0-9_]+\z/', $collation)) {
                throw new InvalidConfigException('Resident export column collation unavailable.');
            }
            $charset = explode('_', $collation)[0];
            $ordered = (bool) $db->createCommand(
                "SELECT CONVERT(:start USING {$charset}) COLLATE {$collation} <= CONVERT(:end USING {$charset}) COLLATE {$collation}",
                [':start' => $this->rangeStart, ':end' => $this->rangeEnd]
            )->queryScalar();
        }
        if (!$ordered) {
            $this->addError($attribute, Yii::t('backend', 'Range end must not precede range start.'));
        }
    }

    public function validateColumns(string $attribute): void
    {
        $columns = $this->selectedColumns;
        if (!is_array($columns) || !array_is_list($columns) || $columns === []
            || count($columns) > count(self::COLUMNS)) {
            $this->addError($attribute, Yii::t('backend', 'Select at least one valid export column.'));
            return;
        }
        $seen = [];
        foreach ($columns as $column) {
            if (!is_string($column) || !in_array($column, self::COLUMNS, true) || isset($seen[$column])) {
                $this->addError($attribute, Yii::t('backend', 'Invalid or duplicate export column.'));
                return;
            }
            $seen[$column] = true;
        }
        $this->selectedColumns = array_values(array_intersect(self::COLUMNS, $columns));
    }

    public function limits(): array
    {
        $defaults = [
            'residentExportMaxRows' => 1000,
            'residentExportMaxCells' => 10000,
            'residentExportBatchSize' => 100,
        ];
        $limits = [];
        foreach ($defaults as $key => $default) {
            $value = array_key_exists($key, Yii::$app->params) ? Yii::$app->params[$key] : $default;
            if (!is_int($value) || $value < 1) {
                throw new InvalidConfigException("Invalid {$key}.");
            }
            $limits[$key] = $value;
        }
        if ($limits['residentExportMaxRows'] >= intdiv(PHP_INT_MAX, count(self::COLUMNS) + 1)
            || $limits['residentExportMaxCells'] < 4) {
            throw new InvalidConfigException('Invalid resident export resource limits.');
        }
        return $limits;
    }

    /** Dimensions for a validated column selection and a bounded resident count. */
    public function dimensions(int $residentCount): array
    {
        if ($residentCount < 0 || $residentCount >= intdiv(PHP_INT_MAX, count(self::COLUMNS) + 1)) {
            throw new \InvalidArgumentException('Invalid resident count.');
        }
        $this->validateColumns('selectedColumns');
        if ($this->hasErrors('selectedColumns')) {
            throw new \InvalidArgumentException('Invalid export columns.');
        }
        $limits = $this->limits();
        $columns = count($this->selectedColumns) + 1;
        $cells = ($residentCount + 1) * $columns;
        $maxResidents = max(0, min(
            $limits['residentExportMaxRows'],
            intdiv($limits['residentExportMaxCells'], $columns) - 1
        ));

        return [
            'residentCount' => $residentCount,
            'selectedColumnCount' => $columns - 1,
            'totalColumns' => $columns,
            'totalCells' => $cells,
            'maxResidents' => $maxResidents,
            'maxRows' => $limits['residentExportMaxRows'],
            'maxCells' => $limits['residentExportMaxCells'],
            'cellQuotaPercent' => 100.0 * $cells / $limits['residentExportMaxCells'],
            'allowed' => $residentCount > 0 && $residentCount <= $maxResidents,
        ];
    }

    private function matchingQuery(): ResidentQuery
    {
        if (!$this->validate()) {
            throw new \InvalidArgumentException('Invalid resident export filters or columns.');
        }
        $this->limits();
        $search = new ResidentSearch();
        $provider = $search->search([
            $search->formName() => $this->getAttributes(self::OPTIONAL_FILTERS),
        ], 'active');
        /** @var ResidentQuery $query */
        $query = $provider->query;
        $query->with = [];
        $field = $this->primaryField;
        $query->andWhere(['>=', $field, $this->rangeStart]);
        if (in_array($field, ['identity_number', 'birth_date'], true)) {
            $query->andWhere(['<=', $field, $this->rangeEnd]);
        } else {
            // Include the entire final prefix (Budi includes Budi Santoso).
            $pattern = strtr($this->rangeEnd, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $query->andWhere(['or', ['<=', $field, $this->rangeEnd],
                new \yii\db\Expression("[[{$field}]] LIKE :residentExportEnd ESCAPE '!'", [':residentExportEnd' => $pattern])]);
        }
        return $query;
    }

    /** Count at most maxRows + 1 matches; over-limit counts are lower bounds. */
    public function preview(): array
    {
        $query = $this->matchingQuery();
        $limit = $this->limits()['residentExportMaxRows'];
        $count = count($query->select('id')->limit($limit + 1)->column());
        return $this->dimensions($count) + ['countIsLowerBound' => $count > $limit];
    }

    /**
     * The extra record detects overflow during generation, including changes
     * since preview. The writer must reject overflow, never silently truncate.
     */
    public function exportQuery(): ResidentQuery
    {
        $query = $this->matchingQuery();
        $relations = array_intersect_key(self::RELATIONS, array_flip($this->selectedColumns));
        return $query
            ->select(array_values(array_unique(['id', ...$this->selectedColumns])))
            ->with(array_values($relations))
            ->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])
            ->limit($this->dimensions(0)['maxResidents'] + 1);
    }
}
