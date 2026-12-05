<?php

namespace common\components;

use common\base\BaseActiveRecord;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\models\Deceased;
use common\models\Marriage;
use common\models\Resident;
use yii\db\ActiveQuery;

/**
 * Coordinates source writes and persisted resident status in one DB transaction.
 * MySQL locking reads avoid using an older repeatable-read snapshot.
 */
final class ResidentStatusSynchronizer
{
    /** The write callback receives the locked persisted source row (null for inserts). */
    public static function mutate(BaseActiveRecord $record, callable $write, ?callable $onStale = null): mixed
    {
        $db = Resident::getDb();
        $attributes = $record->captureAttributeState();
        $oldAttributes = $record->getIsNewRecord() ? null : $record->getOldAttributes();
        $transaction = $db->beginTransaction();
        try {
            $before = $record->getIsNewRecord() ? null : self::sourceRow($record);
            if (!$record->getIsNewRecord() && ($before === null
                || (bool) $before['is_deleted'] !== (bool) $record->getOldAttribute('is_deleted'))) {
                $transaction->rollBack();
                return false;
            }
            if ($before !== null && !$record->matchesLockVersion($before['verlock'])) {
                // Preserve the caller's stale error contract. The callback may throw;
                // invoke it before rollback so the catch block rolls back only once.
                // Do not perform writes or manage transactions in this callback.
                $result = $onStale === null ? false : $onStale();
                $transaction->rollBack();
                return $result;
            }
            $ids = self::partyIds($record, $before ?? [], $attributes);
            self::lockResidents($ids);
            $affected = self::partyIds($record, $before ?? []);
            if ($record instanceof Deceased) {
                $affected = self::withSpouses($affected);
            }
            self::lockResidents($affected);

            $result = $write($before);
            if ($result === false) {
                $transaction->rollBack();
                $record->restoreAttributeState($attributes, $oldAttributes);
                return false;
            }

            $after = self::sourceRow($record);
            if ($after === null) {
                throw new \RuntimeException('Status source disappeared during mutation.');
            }
            // The earlier resident locks prevent deletion until this source commits.
            // Check the actual saved references against current rows, not a stale snapshot.
            if (!(bool) $after['is_deleted']) {
                $columns = $record instanceof Marriage ? ['groom_id', 'bride_id'] : ['resident_id'];
                foreach ($columns as $column) {
                    if ($after[$column] !== null && self::rows(Resident::find()->byId($after[$column])) === []) {
                        $record->addError($column, \Yii::t('common', 'The resident is not active.'));
                        $transaction->rollBack();
                        $record->restoreAttributeState($attributes, $oldAttributes);
                        return false;
                    }
                }
            }
            $ids = self::partyIds($record, $before ?? [], $after);
            if ($record instanceof Deceased) {
                $ids = self::withSpouses($ids);
            }
            self::synchronize(array_merge($affected, $ids));
            $transaction->commit();
            return $result;
        } catch (\Throwable $exception) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            $record->restoreAttributeState($attributes, $oldAttributes);
            throw $exception;
        }
    }

    public static function refresh(int $residentId): bool
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            self::synchronize([$residentId]);
            $transaction->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            throw $exception;
        }
    }

    private static function sourceRow(BaseActiveRecord $record): ?array
    {
        $id = $record->getOldPrimaryKey();
        return self::rows($record::find()->withDeleted()->byId($id))[0] ?? null;
    }

    private static function partyIds(BaseActiveRecord $record, array ...$rows): array
    {
        $ids = [];
        $columns = $record instanceof Marriage ? ['groom_id', 'bride_id'] : ['resident_id'];
        foreach ($rows as $row) {
            foreach ($columns as $column) {
                $id = filter_var($row[$column] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id !== false) {
                    $ids[] = $id;
                }
            }
        }
        return self::normalize($ids);
    }

    private static function normalize(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids, SORT_NUMERIC);
        return $ids;
    }

    private static function rows(ActiveQuery $query): array
    {
        $command = $query->createCommand(Resident::getDb());
        return Resident::getDb()->createCommand($command->getRawSql() . ' FOR UPDATE')->queryAll();
    }

    private static function lockResidents(array $ids): void
    {
        foreach (self::normalize($ids) as $id) {
            self::rows(Resident::find()->withDeleted()->byId($id));
        }
    }

    private static function withSpouses(array $ids): array
    {
        $affected = $ids;
        foreach ($ids as $id) {
            foreach (self::rows(Marriage::find()->byResident($id)) as $marriage) {
                foreach (['groom_id', 'bride_id'] as $column) {
                    if ($marriage[$column] !== null) {
                        $affected[] = (int) $marriage[$column];
                    }
                }
            }
        }
        return self::normalize($affected);
    }

    /** @internal Current death date from a locking read; requires an active transaction. */
    public static function deathDate(int $id): ?string
    {
        if (!Resident::getDb()->getTransaction()?->getIsActive()) {
            throw new \LogicException('A locking death date read requires an active transaction.');
        }
        $row = self::rows(Deceased::find()->byResident($id))[0] ?? null;
        return $row['death_date'] ?? null;
    }

    private static function synchronize(array $ids): void
    {
        self::lockResidents($ids);
        $today = date('Y-m-d');
        foreach (self::normalize($ids) as $id) {
            $resident = self::rows(Resident::find()->withDeleted()->byId($id))[0] ?? null;
            if ($resident === null) {
                throw new \RuntimeException('Affected resident not found: ' . $id);
            }
            $death = self::deathDate($id);
            $life = $death !== null && $death <= $today ? LifeStatusHelper::DECEASED : LifeStatusHelper::ALIVE;
            $marital = self::maritalStatus($id, $life === LifeStatusHelper::DECEASED ? $death : $today, $life === LifeStatusHelper::DECEASED);
            $oldMarital = $resident['marital_status'] === null ? null : (int) $resident['marital_status'];
            if ((int) $resident['life_status'] === $life && $oldMarital === $marital) {
                continue;
            }
            // Use the locked row, not a fresh non-locking read. Native instance
            // persistence owns audit attributes and the optimistic version increment.
            $model = new Resident();
            Resident::populateRecord($model, $resident);
            $model->life_status = $life;
            $model->marital_status = $marital;
            if ($model->update(false, ['life_status', 'marital_status', 'updated_at', 'updated_by']) !== 1) {
                throw new \RuntimeException('Unable to synchronize resident status: ' . $id);
            }
        }
    }

    private static function maritalStatus(int $id, string $cutoff, bool $ownDeath): ?int
    {
        $latestEnd = null;
        $latestStatus = null;
        foreach (self::rows(Marriage::find()->byResident($id)) as $marriage) {
            $start = $marriage['marriage_date'];
            $divorce = $marriage['divorce_date'];
            if ($start !== null && $start > $cutoff) {
                continue;
            }
            $divorce = $divorce !== null && $divorce <= $cutoff ? $divorce : null;
            $other = (int) $marriage['groom_id'] === $id ? $marriage['bride_id'] : $marriage['groom_id'];
            $death = $other === null ? null : self::deathDate((int) $other);
            if ($death !== null && ($death > $cutoff || ($start !== null && $death < $start))) {
                $death = null;
            }
            // Unknown marriage date alone does not establish a marriage.
            if ($start === null && $divorce === null) {
                continue;
            }
            if ($start !== null && $divorce === null && $death === null) {
                return MaritalStatusHelper::MARRIED;
            }
            if ($death !== null && ($divorce === null || $death < $divorce)) {
                $end = $death;
                $status = $ownDeath && $death === $cutoff ? null : MaritalStatusHelper::WIDOWED;
            } else {
                $end = $divorce;
                $status = $death !== null && $death === $divorce ? null : MaritalStatusHelper::DIVORCED;
            }
            if ($latestEnd === null || $end > $latestEnd) {
                $latestEnd = $end;
                $latestStatus = $status;
            } elseif ($end === $latestEnd && $status !== $latestStatus) {
                $latestStatus = null;
            }
        }
        return $latestStatus;
    }
}
