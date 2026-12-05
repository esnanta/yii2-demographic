<?php

namespace common\models;

use common\models\base\ResidentDisability as BaseResidentDisability;
use Yii;
use common\components\ActiveReferenceGuard;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class ResidentDisability extends BaseResidentDisability
{
    private const ACTIVE_REFERENCES = [
        'disability_id' => Disability::class,
        'resident_id' => Resident::class,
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

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            [['resident_id', 'disability_id'], 'integer', 'min' => 1],
        ]);
    }

    /** Locate an existing deleted pair without changing its state. */
    public function findDeletedPair(): ?self
    {
        if (!filter_var($this->resident_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            || !filter_var($this->disability_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            return null;
        }

        return static::find()->deleted()
            ->byResident((int) $this->resident_id)
            ->byDisability((int) $this->disability_id)
            ->one();
    }

    public function restore(): bool
    {
        return ActiveReferenceGuard::mutate($this, self::ACTIVE_REFERENCES,
            fn () => $this->restorePersistedPair());
    }

    private function restorePersistedPair(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        $this->clearErrors();
        // Read the persisted pair, not dirty or stale attributes on this instance.
        $record = static::find()->deleted()->byId($this->getOldPrimaryKey())->one();
        if ($record === null) {
            return false;
        }
        $residentId = $record->resident_id;
        $disabilityId = $record->disability_id;
        if (!Resident::find()->byId($residentId)->exists()) {
            $this->addError('resident_id', Yii::t('common', 'The resident is not active.'));
        }
        if (!Disability::find()->byId($disabilityId)->exists()) {
            $this->addError('disability_id', Yii::t('common', 'The disability reference is not active.'));
        }

        if ($this->hasErrors() || !parent::restore()) {
            return false;
        }
        return $this->refresh();
    }
}
