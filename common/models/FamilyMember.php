<?php

namespace common\models;

use common\models\base\FamilyMember as BaseFamilyMember;
use common\helpers\FamilyRelationshipHelper;
use Yii;
use common\components\FamilyMembershipSynchronizer;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class FamilyMember extends BaseFamilyMember
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['family_relationship', 'in', 'range' => array_keys(FamilyRelationshipHelper::getList())],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['end_date', 'validatePeriodOrder'],
            ['resident_id', 'validateMembershipOverlap'],
        ]);
    }

    public function validatePeriodOrder(string $attribute): void
    {
        if (!$this->hasErrors('start_date') && $this->start_date !== null
            && $this->end_date !== null && $this->end_date <= $this->start_date) {
            $this->addError($attribute, Yii::t('common', 'End date must be after start date.'));
        }
    }

    public function validateMembershipOverlap(string $attribute): void
    {
        if ($this->hasErrors('family_id') || $this->hasErrors('start_date') || $this->hasErrors('end_date')) {
            return;
        }

        $query = static::find()->byResident((int) $this->resident_id)
            ->overlappingPeriod($this->start_date, $this->end_date);
        if (!$this->getIsNewRecord()) {
            $query->andWhere(['<>', 'id', $this->getOldPrimaryKey()]);
        }
        if ($query->exists()) {
            $this->addError($attribute, Yii::t('common', 'The resident already has an overlapping family membership.'));
        }
    }

    public function insert($runValidation = true, $attributes = null)
    {
        return FamilyMembershipSynchronizer::mutate($this, fn () => parent::insert($runValidation, $attributes));
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        return FamilyMembershipSynchronizer::mutate($this, fn () => parent::update($runValidation, $attributeNames));
    }

    public function softDelete(): bool
    {
        return FamilyMembershipSynchronizer::mutate($this, fn () => parent::softDelete());
    }

    public function restore(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }
        return FamilyMembershipSynchronizer::mutate($this, function () {
            $record = static::find()->deleted()->byId($this->getOldPrimaryKey())->one();
            if ($record === null || !$record->validate()) {
                if ($record !== null) {
                    $this->addErrors($record->getErrors());
                }
                return false;
            }
            return parent::restore();
        });
    }

    /** @internal Used only by the transactional header synchronizer. */
    public function insertForHeadSynchronization(): bool
    {
        if (!$this->getIsNewRecord() || !static::getDb()->getTransaction()?->getIsActive()) {
            throw new \LogicException('Head synchronization requires a new record and an active transaction.');
        }
        return parent::insert(false);
    }
}
