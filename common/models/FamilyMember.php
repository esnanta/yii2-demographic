<?php

namespace common\models;

use common\models\base\FamilyMember as BaseFamilyMember;
use common\helpers\FamilyRelationshipHelper;
use Yii;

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
}
