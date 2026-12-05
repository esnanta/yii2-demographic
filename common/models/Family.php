<?php

namespace common\models;

use common\models\base\Family as BaseFamily;
use common\models\query\FamilyMemberQuery;
use Yii;
use common\components\FamilyMembershipSynchronizer;
use common\components\ActiveReferenceGuard;
use yii\db\ActiveQuery;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Family extends BaseFamily
{
    private const ACTIVE_REFERENCES = [
        'province_id' => Province::class,
        'regency_id' => Regency::class,
        'district_id' => District::class,
        'village_id' => Village::class,
    ];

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

    /** Change the head using the existing transactional membership synchronizer. */
    public function changeHead(?int $residentId): bool
    {
        $this->clearErrors();
        if ($this->getIsNewRecord() || (bool) $this->getOldAttribute('is_deleted')
            || ($residentId !== null && $residentId < 1)) {
            $this->addError('head_id', Yii::t('common', 'Select an active living resident as the new family head.'));
            return false;
        }
        if ((string) $residentId === (string) $this->getOldAttribute('head_id')) {
            $this->addError('head_id', Yii::t('common', 'Select a different family head.'));
            return false;
        }
        $previous = $this->head_id;
        $this->head_id = $residentId;
        try {
            if ($this->save(true, ['head_id', 'updated_at', 'updated_by'])) {
                return true;
            }
            $this->head_id = $previous;
            return false;
        } catch (\yii\db\StaleObjectException $exception) {
            $this->head_id = $previous;
            $this->addError('head_id', Yii::t('common', 'The family head has changed. Reload the record.'));
            return false;
        } catch (\Throwable $exception) {
            $this->head_id = $previous;
            throw $exception;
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
        return ActiveReferenceGuard::mutate($this, self::ACTIVE_REFERENCES,
            fn () => FamilyMembershipSynchronizer::mutate($this, fn () => parent::insert($runValidation, $attributes)));
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        $write = fn () => FamilyMembershipSynchronizer::mutate($this, fn () => parent::update($runValidation, $attributeNames),
            static fn () => throw new \yii\db\StaleObjectException('The object being updated is outdated.'));
        if (!ActiveReferenceGuard::changesReferences($this, self::ACTIVE_REFERENCES, $attributeNames)) {
            return $write();
        }
        return ActiveReferenceGuard::mutate($this, self::ACTIVE_REFERENCES, $write);
    }

    public function softDelete(): bool
    {
        return FamilyMembershipSynchronizer::mutate($this, fn () => parent::softDelete());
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
        return FamilyMembershipSynchronizer::mutate($this, function () {
            $record = static::find()->deleted()->byId($this->getOldPrimaryKey())->one();
            if ($record === null || !$record->validate()) {
                if ($record !== null) {
                    $this->addErrors($record->getErrors());
                }
                return false;
            }
            if (!parent::restore()) {
                return false;
            }
            // Rehydrate the restored header inside the transaction before reconciliation.
            return $this->refresh();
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

    /** Selected active reference only; never load the entire option list. */
    public static function selectedReferenceOptions($id): array
    {
        if ((!is_int($id) && !is_string($id)) || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return [];
        }
        $row = static::find()->byId((int) $id)->select(['id', 'family_register_number'])->asArray()->one();
        return $row === null ? [] : [$row['id'] => $row['family_register_number'] ?: '#' . $row['id']];
    }

    /** Bounded reference lookup; returns only identifiers and display labels. */
    public static function searchReferences(string $term, int $page = 1): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2 || mb_strlen($term) > 100 || $page < 1 || $page > 1000) {
            return ['results' => [], 'pagination' => ['more' => false]];
        }
        $query = static::find()->select(['id', 'family_register_number']);
        if (preg_match('/^#[1-9][0-9]*$/D', $term) && filter_var(substr($term, 1), FILTER_VALIDATE_INT) !== false) {
            $query->byId((int) substr($term, 1));
        } else {
            $query->andWhere(['like', 'family_register_number', $term]);
        }
        $rows = $query->orderBy(['family_register_number' => SORT_ASC, 'id' => SORT_ASC])
            ->offset(($page - 1) * 20)->limit(21)->asArray()->all();
        return [
            'results' => array_map(static fn ($row) => [
                'id' => (string) $row['id'],
                'text' => $row['family_register_number'] ?: '#' . $row['id'],
            ], array_slice($rows, 0, 20)),
            'pagination' => ['more' => $page < 1000 && count($rows) > 20],
        ];
    }

}
