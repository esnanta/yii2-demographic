<?php

namespace common\models;

use common\helpers\BloodTypeHelper;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\helpers\SexCodeHelper;
use common\models\base\Resident as BaseResident;
use Yii;
use common\components\ResidentStatusSynchronizer;
use yii\db\ActiveQuery;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Resident extends BaseResident
{
    public function softDelete(): bool
    {
        if ($this->getIsNewRecord() || (bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }
        $id = $this->getOldPrimaryKey();
        $record = static::find()->byId($id)->one();
        if ($record === null) {
            return false;
        }
        foreach (['headedFamilies', 'familyMembers', 'residentDisabilities', 'marriagesAsBride', 'marriagesAsGroom', 'deceased'] as $relation) {
            if ($record->getRelation($relation)->exists()) {
                $this->addError('resident_name', Yii::t('common', 'This resident is still referenced by active records and cannot be deleted.'));
                return false;
            }
        }
        return parent::softDelete();
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['identity_number', 'match', 'pattern' => '/\A[0-9]{16}\z/'],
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
        return static::find()->select(['resident_name', 'id'])
            ->orderBy(['resident_name' => SORT_ASC, 'id' => SORT_ASC])
            ->indexBy('id')->column();
    }
}
