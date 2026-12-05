<?php

namespace common\components;

use common\base\BaseActiveRecord;
use Yii;

/** Keep active master references valid until the dependent write commits. */
final class ActiveReferenceGuard
{
    /**
     * Validate actual persisted references, including restricted writes and restores.
     * The transaction also covers model-specific side effects and restores object state on failure.
     *
     * @param array<string, class-string<BaseActiveRecord>> $references
     */
    public static function mutate(BaseActiveRecord $record, array $references, callable $write): mixed
    {
        $db = $record::getDb();
        $attributes = $record->captureAttributeState();
        // Yii returns an empty array for new records; restoring it would mark the record as persisted.
        $old = $record->getIsNewRecord() ? null : $record->getOldAttributes();
        $transaction = $db->beginTransaction();
        try {
            $result = $write();
            if ($result !== false) {
                // Read the actual saved row, not dirty attributes excluded from the write.
                $query = $record::find()->withDeleted()->byId($record->getOldPrimaryKey());
                $row = $db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryOne();
                if ($row === false) {
                    throw new \RuntimeException('Reference source disappeared during mutation.');
                }
                if (!(bool) $row['is_deleted']) {
                    foreach ($references as $field => $class) {
                        if ($row[$field] === null) {
                            continue;
                        }
                        // Shared locks permit independent dependent writes but exclude reference removal.
                        $query = $class::find()->byId($row[$field]);
                        if ($db->createCommand($query->createCommand($db)->getRawSql() . ' LOCK IN SHARE MODE')->queryOne() === false) {
                            $record->addError($field, Yii::t('common', 'The selected reference is not active.'));
                            $result = false;
                        }
                    }
                }
            }
            if ($result === false) {
                $transaction->rollBack();
                $record->restoreAttributeState($attributes, $old);
                return false;
            }
            $transaction->commit();
            return $result;
        } catch (\Throwable $exception) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            $record->restoreAttributeState($attributes, $old);
            throw $exception;
        }
    }

    /** Only reference-changing updates need a new reference check. */
    public static function changesReferences(BaseActiveRecord $record, array $references, ?array $attributes): bool
    {
        return $record->getDirtyAttributes(array_values(array_intersect(
            array_keys($references), $attributes ?? array_keys($references)
        ))) !== [];
    }
}
