<?php

namespace common\models\traits;

use Yii;

/** Prevent logical removal of master records still used by non-deleted records. */
trait ProtectMasterReferences
{
    abstract protected function dependentRelations(): array;

    public function softDelete(): bool
    {
        if ($this->getIsNewRecord() || (bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        // Use the persisted key rather than a possibly modified form attribute.
        $record = static::find()->byId($this->getOldPrimaryKey())->one();
        if ($record === null) {
            return false;
        }

        foreach ($this->dependentRelations() as $relation) {
            if ($record->getRelation($relation)->exists()) {
                $this->addError('title', Yii::t('common', 'This master record is still in use and cannot be deleted.'));
                return false;
            }
        }

        return parent::softDelete();
    }
}
