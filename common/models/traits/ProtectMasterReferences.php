<?php

namespace common\models\traits;

use Yii;

/** Prevent logical removal of master records still used by non-deleted records. */
trait ProtectMasterReferences
{
    abstract protected function dependentRelations(): array;

    public function restore(): bool
    {
        $this->clearErrors();
        if (!parent::restore()) {
            return false;
        }

        // Discard unsaved edits; restoration changes lifecycle metadata only.
        return $this->refresh();
    }

    public function softDelete(): bool
    {
        if ($this->getIsNewRecord() || (bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        $db = static::getDb();
        $transaction = $db->beginTransaction();
        try {
            // Serialize removal with dependent writes on the persisted reference row.
            $query = static::find()->byId($this->getOldPrimaryKey());
            $row = $db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryOne();
            if ($row === false || !$this->matchesLockVersion($row['verlock'])) {
                $transaction->rollBack();
                return false;
            }
            $record = new static();
            static::populateRecord($record, $row);
            foreach ($this->dependentRelations() as $relation) {
                // A locking read sees committed dependents even inside an older snapshot.
                $query = $record->getRelation($relation)->limit(1);
                if ($db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryOne() !== false) {
                    $this->addError('title', Yii::t('common', 'This master record is still in use and cannot be deleted.'));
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
}
