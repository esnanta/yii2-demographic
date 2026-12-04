<?php

namespace common\models;

use common\models\base\Deceased as BaseDeceased;
use Yii;
use common\components\ResidentStatusSynchronizer;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Deceased extends BaseDeceased
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['resident_id', 'integer', 'min' => 1],
            [['death_date', 'burial_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['death_date', 'validateDeathDate'],
            ['burial_date', 'validateBurialDate'],
        ]);
    }

    public function validateDeathDate(string $attribute): void
    {
        if ($this->death_date > date('Y-m-d')) {
            $this->addError($attribute, Yii::t('common', 'Death date cannot be in the future.'));
        }
        if (!$this->hasErrors('resident_id')) {
            $resident = Resident::find()->byId($this->resident_id)->one();
            if ($resident !== null && $resident->birth_date !== null
                && $this->death_date < $resident->birth_date) {
                $this->addError($attribute, Yii::t('common', 'Death date cannot precede birth date.'));
            }
        }
    }

    public function validateBurialDate(string $attribute): void
    {
        if (!$this->hasErrors('death_date') && $this->death_date !== null
            && $this->burial_date < $this->death_date) {
            $this->addError($attribute, Yii::t('common', 'Burial date cannot precede death date.'));
        }
    }

    public function findDeletedRecord(): ?self
    {
        if (!filter_var($this->resident_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            return null;
        }

        return static::find()->deleted()->byResident((int) $this->resident_id)->one();
    }

    public function restore(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }
        $this->clearErrors();
        return ResidentStatusSynchronizer::mutate($this, fn () => $this->restoreValidated());
    }

    private function restoreValidated(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        // Validate persisted values rather than unsaved corrections.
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
        // Discard unsaved edits after restoration of the persisted record.
        $this->setAttributes($record->getAttributes(), false);
        foreach (['is_deleted', 'deleted_at', 'deleted_by', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
            $this->setAttribute($attribute, $this->getOldAttribute($attribute));
        }
        $this->setOldAttributes($this->getAttributes());
        return true;
    }

    public function insert($runValidation = true, $attributes = null)
    {
        return ResidentStatusSynchronizer::mutate($this, fn () => parent::insert($runValidation, $attributes));
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        return ResidentStatusSynchronizer::mutate($this, fn () => parent::update($runValidation, $attributeNames),
            static fn () => throw new \yii\db\StaleObjectException('The object being updated is outdated.'));
    }

    public function softDelete(): bool
    {
        return ResidentStatusSynchronizer::mutate($this, fn () => parent::softDelete());
    }
}
