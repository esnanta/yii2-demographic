<?php

namespace common\models;

use common\helpers\BloodTypeHelper;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\helpers\SexCodeHelper;
use common\models\base\Resident as BaseResident;
use Yii;
use common\components\ResidentStatusSynchronizer;
use common\components\ActiveReferenceGuard;
use yii\db\ActiveQuery;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Resident extends BaseResident
{
    private const ACTIVE_REFERENCES = [
        'education_id' => Education::class,
        'income_id' => Income::class,
        'nationality_id' => Nationality::class,
        'occupation_id' => Occupation::class,
        'religion_id' => Religion::class,
    ];

    public function insert($runValidation = true, $attributes = null)
    {
        return ActiveReferenceGuard::mutate($this, self::ACTIVE_REFERENCES,
            fn () => parent::insert($runValidation, $attributes));
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        if (!ActiveReferenceGuard::changesReferences($this, self::ACTIVE_REFERENCES, $attributeNames)) {
            return parent::update($runValidation, $attributeNames);
        }
        return ActiveReferenceGuard::mutate($this, self::ACTIVE_REFERENCES,
            fn () => parent::update($runValidation, $attributeNames));
    }

    public function softDelete(): bool
    {
        if ($this->getIsNewRecord() || (bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }
        $db = static::getDb();
        $transaction = $db->beginTransaction();
        try {
            $query = static::find()->byId($this->getOldPrimaryKey());
            $row = $db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryOne();
            if ($row === false || !$this->matchesLockVersion($row['verlock'])) {
                $transaction->rollBack();
                return false;
            }
            $record = new static();
            static::populateRecord($record, $row);
            foreach (['headedFamilies', 'familyMembers', 'residentDisabilities', 'marriagesAsBride', 'marriagesAsGroom', 'deceased'] as $relation) {
                $query = $record->getRelation($relation)->limit(1);
                if ($db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryOne() !== false) {
                    $this->addError('resident_name', Yii::t('common', 'This resident is still referenced by active records and cannot be deleted.'));
                    $transaction->rollBack();
                    return false;
                }
            }
            if (!parent::softDelete()) {
                $transaction->rollBack();
                return false;
            }
            $transaction->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            throw $exception;
        }
    }

    public function restore(): bool
    {
        return ActiveReferenceGuard::mutate($this, self::ACTIVE_REFERENCES,
            fn () => $this->restorePersistedReferences());
    }

    private function restorePersistedReferences(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        $this->clearErrors();
        // Validate persisted references and attributes, not unsaved corrections.
        $record = static::find()->deleted()->byId($this->getOldPrimaryKey())->one();
        if ($record === null) {
            return false;
        }
        if (!$record->validate()) {
            $this->addErrors($record->getErrors());
            return false;
        }

        if (!parent::restore()) {
            return false;
        }
        return $this->refresh();
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            // Use anchors compatible with both PCRE and JavaScript ActiveForm validation.
            ['identity_number', 'match', 'pattern' => '/^[0-9]{16}(?![\s\S])/'],
            ['birth_date', 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['birth_date', 'validateBirthDate'],
            [['religion_id', 'education_id', 'occupation_id', 'income_id', 'nationality_id'], 'integer', 'min' => 1],
            ['sex_code', 'in', 'range' => array_keys(SexCodeHelper::getList())],
            ['blood_type', 'in', 'range' => array_keys(BloodTypeHelper::getList())],
            ['marital_status', 'in', 'range' => array_keys(MaritalStatusHelper::getList())],
            ['life_status', 'in', 'range' => array_keys(LifeStatusHelper::getList())],
            ['life_status', 'required'],
        ]);
    }

    public function validateBirthDate(string $attribute): void
    {
        if ($this->birth_date !== null && $this->birth_date > date('Y-m-d')) {
            $this->addError($attribute, Yii::t('common', 'Birth date cannot be in the future.'));
        }
        if (!$this->getIsNewRecord() && $this->birth_date !== null && !$this->hasErrors($attribute)) {
            $death = Deceased::find()->byResident((int) $this->getOldPrimaryKey())->one();
            if ($death !== null && $this->birth_date > $death->death_date) {
                $this->addError($attribute, Yii::t('common', 'Birth date cannot be after death date.'));
            }
        }
    }

    public function safeAttributes(): array
    {
        return array_values(array_diff(parent::safeAttributes(), [
            'marital_status', 'life_status',
        ]));
    }

    public function refreshMaritalStatus(): bool
    {
        return $this->refreshDerivedStatuses();
    }

    public function refreshLifeStatus(): bool
    {
        return $this->refreshDerivedStatuses();
    }

    private function refreshDerivedStatuses(): bool
    {
        if ($this->getIsNewRecord()) {
            return false;
        }
        ResidentStatusSynchronizer::refresh((int) $this->getOldPrimaryKey());
        $record = static::find()->withDeleted()->byId($this->getOldPrimaryKey())->one();
        if ($record === null) {
            return false;
        }
        foreach (['marital_status', 'life_status', 'updated_at', 'updated_by'] as $attribute) {
            $this->setAttribute($attribute, $record->$attribute);
            $this->setOldAttribute($attribute, $record->$attribute);
        }
        return true;
    }

    public function getMarriagesAsBride(): ActiveQuery
    {
        return $this->hasMany(Marriage::class, ['bride_id' => 'id']);
    }

    public function getMarriagesAsGroom(): ActiveQuery
    {
        return $this->hasMany(Marriage::class, ['groom_id' => 'id']);
    }

    public function getHeadedFamilies(): ActiveQuery
    {
        return $this->hasMany(Family::class, ['head_id' => 'id']);
    }

    public function getCurrentFamilyMembers(): \common\models\query\FamilyMemberQuery
    {
        return $this->hasMany(FamilyMember::class, ['resident_id' => 'id'])->current();
    }

    public function getMemberFamilies(): ActiveQuery
    {
        return $this->hasMany(Family::class, ['id' => 'family_id'])
            ->via('currentFamilyMembers');
    }

    public function getDisabilities(): ActiveQuery
    {
        return $this->hasMany(Disability::class, ['id' => 'disability_id'])
            ->via('residentDisabilities');
    }

    public static function referenceOptions(): array
    {
        return \yii\helpers\ArrayHelper::map(
            static::find()->select(['id', 'resident_name', 'identity_number'])
                ->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])->asArray()->all(),
            'id',
            static fn ($row) => self::referenceLabel($row)
        );
    }

    private static function referenceLabel(array $row): string
    {
        return $row['resident_name'] . ($row['identity_number'] ? ' (' . $row['identity_number'] . ')' : '');
    }

    /** Selected active reference only; never load the entire option list. */
    public static function selectedReferenceOptions($id): array
    {
        if ((!is_int($id) && !is_string($id)) || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return [];
        }
        $row = static::find()->byId((int) $id)->select(['id', 'resident_name', 'identity_number'])->asArray()->one();
        return $row === null ? [] : [$row['id'] => self::referenceLabel($row)];
    }

    /** Bounded reference lookup; returns only identifiers and display labels. */
    public static function searchReferences(string $term, int $page = 1): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2 || mb_strlen($term) > 100 || $page < 1 || $page > 1000) {
            return ['results' => [], 'pagination' => ['more' => false]];
        }
        $query = static::find()->select(['id', 'resident_name', 'identity_number']);
        $query->andWhere(['or', ['like', 'resident_name', $term], ['like', 'identity_number', $term]]);
        $rows = $query->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])
            ->offset(($page - 1) * 20)->limit(21)->asArray()->all();
        return [
            'results' => array_map(static fn ($row) => [
                'id' => (string) $row['id'],
                'text' => self::referenceLabel($row),
            ], array_slice($rows, 0, 20)),
            'pagination' => ['more' => $page < 1000 && count($rows) > 20],
        ];
    }

}
