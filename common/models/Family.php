<?php

namespace common\models;

use common\models\base\Family as BaseFamily;
use common\models\query\FamilyMemberQuery;
use Yii;
use common\components\FamilyMembershipSynchronizer;
use yii\db\ActiveQuery;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Family extends BaseFamily
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['issued_date', 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['village_id', 'validateGeography'],
            ['district_id', 'validateGeography'],
            ['regency_id', 'validateGeography'],
        ]);
    }

    public function validateGeography(string $attribute): void
    {
        if ($attribute === 'village_id') {
            $village = Village::find()->byId($this->village_id)->one();
            if ($village === null) {
                return;
            }
            $district = District::find()->byId($village->district_id)->one();
            if ($this->district_id !== null && (int) $this->district_id !== (int) $village->district_id) {
                $this->addError($attribute, Yii::t('common', 'Village does not belong to the selected district.'));
                return;
            }
        } elseif ($attribute === 'district_id') {
            $district = District::find()->byId($this->district_id)->one();
        } else {
            $district = null;
        }

        if ($district !== null && $this->regency_id !== null
            && (int) $this->regency_id !== (int) $district->regency_id) {
            $this->addError($attribute, Yii::t('common', 'District does not belong to the selected regency.'));
            return;
        }

        $regencyId = $district !== null ? $district->regency_id : $this->regency_id;
        if ($regencyId !== null && $this->province_id !== null) {
            $regency = Regency::find()->byId($regencyId)->one();
            if ($regency !== null && (int) $this->province_id !== (int) $regency->province_id) {
                $this->addError($attribute, Yii::t('common', 'Regency does not belong to the selected province.'));
            }
        }
    }

    public function getCurrentFamilyMembers(): FamilyMemberQuery
    {
        return $this->hasMany(FamilyMember::class, ['family_id' => 'id'])->current();
    }

    public function getResidents(): ActiveQuery
    {
        return $this->hasMany(Resident::class, ['id' => 'resident_id'])
            ->via('currentFamilyMembers');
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

    public static function referenceOptions(): array
    {
        return \yii\helpers\ArrayHelper::map(
            static::find()->select(['id', 'family_register_number'])
                ->orderBy(['family_register_number' => SORT_ASC, 'id' => SORT_ASC])->asArray()->all(),
            'id',
            static fn ($row) => $row['family_register_number'] ?: '#' . $row['id']
        );
    }
}
