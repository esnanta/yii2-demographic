<?php

namespace common\models;

use common\models\base\ResidentDisability as BaseResidentDisability;
use Yii;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class ResidentDisability extends BaseResidentDisability
{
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
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        // Restore the persisted pair, never uncommitted changes to its keys.
        $residentId = $this->getOldAttribute('resident_id');
        $disabilityId = $this->getOldAttribute('disability_id');
        if (!Resident::find()->byId($residentId)->exists()) {
            $this->addError('resident_id', Yii::t('common', 'The resident is not active.'));
        }
        if (!Disability::find()->byId($disabilityId)->exists()) {
            $this->addError('disability_id', Yii::t('common', 'The disability reference is not active.'));
        }

        return !$this->hasErrors() && parent::restore();
    }
}
