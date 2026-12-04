<?php

namespace common\components;

use common\base\BaseActiveRecord;
use common\helpers\FamilyRelationshipHelper;
use common\helpers\LifeStatusHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use Yii;
use yii\db\ActiveQuery;

/** Maintains the family header and membership history in one transaction. */
final class FamilyMembershipSynchronizer
{
    public static function mutate(BaseActiveRecord $record, callable $write, ?callable $onStale = null): mixed
    {
        $transaction = Family::getDb()->beginTransaction();
        $attributes = $record->captureAttributeState();
        $old = $record->getIsNewRecord() ? null : $record->getOldAttributes();
        try {
            $before = $old === null ? null : self::row($record::find()->withDeleted()->byId($record->getOldPrimaryKey()));
            if ($old !== null && ($before === null
                || (bool) $before['is_deleted'] !== (bool) $record->getOldAttribute('is_deleted'))) {
                $transaction->rollBack();
                return false;
            }
            if ($record instanceof Family && $before !== null
                && (string) $before['head_id'] !== (string) ($old['head_id'] ?? null)) {
                $transaction->rollBack();
                return self::fail($record, 'head_id', 'The family head has changed. Reload the record.');
            }
            if ($before !== null && !$record->matchesLockVersion($before['verlock'])) {
                // Preserve the caller's stale error contract. The callback may throw;
                // invoke it before rollback so the catch block rolls back only once.
                // Do not perform writes or manage transactions in this callback.
                $result = $onStale === null ? false : $onStale();
                $transaction->rollBack();
                return $result;
            }
            $familyIds = $record instanceof Family
                ? self::ids([$before['id'] ?? null])
                : self::ids([$before['family_id'] ?? null, $record->family_id]);
            $residentIds = $record instanceof Family
                ? self::ids([$before['head_id'] ?? null, $record->head_id])
                : self::ids([$before['resident_id'] ?? null, $record->resident_id]);
            foreach ($familyIds as $id) {
                self::row(Family::find()->withDeleted()->byId($id));
            }
            foreach ($residentIds as $id) {
                self::row(Resident::find()->withDeleted()->byId($id));
            }
            $result = $write();
            if ($result === false) {
                $transaction->rollBack();
                $record->restoreAttributeState($attributes, $old);
                return false;
            }
            $after = self::row($record::find()->withDeleted()->byId($record->getOldPrimaryKey()));
            if ($after === null) {
                throw new \RuntimeException('Family source disappeared.');
            }
            $ok = $record instanceof Family
                ? self::reconcile($record, $before, $after)
                : self::checkMember($record, $before, $after);
            if (!$ok) {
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

    private static function ids(array $values): array
    {
        $ids = [];
        foreach ($values as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false) {
                $ids[] = $id;
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids, SORT_NUMERIC);
        return $ids;
    }

    private static function rows(ActiveQuery $query): array
    {
        $db = Family::getDb();
        return $db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryAll();
    }

    private static function row(ActiveQuery $query): ?array
    {
        return self::rows($query)[0] ?? null;
    }

    private static function fail(BaseActiveRecord $record, string $attribute, string $message): bool
    {
        $record->addError($attribute, Yii::t('common', $message));
        return false;
    }

    private static function reconcile(Family $record, ?array $before, array $after): bool
    {
        $id = (int) $after['id'];
        $today = date('Y-m-d');
        $members = self::rows(FamilyMember::find()->byFamily($id));
        if ((bool) $after['is_deleted']) {
            if ($members !== []) {
                return self::fail($record, 'head_id', 'Remove or archive family memberships before deleting the family.');
            }
            return true;
        }
        $head = $after['head_id'] === null ? null : (int) $after['head_id'];
        $oldHead = isset($before['head_id']) ? (int) $before['head_id'] : null;
        $currentHead = null;
        foreach ($members as $member) {
            if ((int) $member['family_relationship'] !== FamilyRelationshipHelper::HEAD
                || ($member['end_date'] !== null && $member['end_date'] <= $today)) {
                continue;
            }
            if (($member['start_date'] !== null && $member['start_date'] > $today) || $member['end_date'] !== null) {
                return self::fail($record, 'head_id', 'Current head membership must be open-ended and effective today.');
            }
            if ((int) $member['resident_id'] === $head) {
                if ($currentHead !== null) {
                    return self::fail($record, 'head_id', 'The family has conflicting head memberships.');
                }
                $currentHead = $member;
                continue;
            }
            if ((int) $member['resident_id'] !== $oldHead || $oldHead === $head) {
                return self::fail($record, 'head_id', 'The family has conflicting head memberships.');
            }
            // A deceased former head has no successor membership.
            $former = self::row(Resident::find()->byId((int) $member['resident_id']));
            if ($former === null) {
                return self::fail($record, 'head_id', 'Family and resident must be active.');
            }
            if ((int) $former['life_status'] === LifeStatusHelper::DECEASED && $member['start_date'] !== $today) {
                $closed = self::updateMembership($member, ['end_date' => $today]);
            } else {
                // Keep the living former head, or correct a same-day role without a zero-length period.
                $closed = self::changeRole($member, null, $today);
            }
            if (!$closed) {
                return self::fail($record, 'head_id', 'Unable to change the head membership.');
            }
        }
        if ($head === null) {
            return true;
        }
        $resident = self::row(Resident::find()->byId($head));
        if ($resident === null || ($head !== $oldHead && (int) $resident['life_status'] === LifeStatusHelper::DECEASED)) {
            return self::fail($record, 'head_id', 'Select an active living resident as the new family head.');
        }
        if ($currentHead !== null) {
            return true;
        }
        if ((int) $resident['life_status'] === LifeStatusHelper::DECEASED) {
            return self::fail($record, 'head_id', 'Select an active living resident as the new family head.');
        }
        $overlaps = self::rows(FamilyMember::find()->byResident($head)->overlappingPeriod($today, null));
        if (count($overlaps) > 1 || ($overlaps !== [] && ((int) $overlaps[0]['family_id'] !== $id
            || ($overlaps[0]['start_date'] !== null && $overlaps[0]['start_date'] > $today)
            || $overlaps[0]['end_date'] !== null))) {
            return self::fail($record, 'head_id', 'The resident already has an overlapping family membership.');
        }
        if ($overlaps !== []) {
            return self::changeRole($overlaps[0], FamilyRelationshipHelper::HEAD, $today)
                ?: self::fail($record, 'head_id', 'Unable to change the head membership.');
        }
        return self::insertMembership($id, $head, FamilyRelationshipHelper::HEAD, $today)
            ?: self::fail($record, 'head_id', 'Unable to change the head membership.');
    }

    /** Internal writes are part of the header operation, not separate member mutations. */
    private static function changeRole(array $row, ?int $role, string $today): bool
    {
        if ($row['start_date'] === $today) {
            if (($row['family_relationship'] === null ? null : (int) $row['family_relationship']) === $role) {
                return true;
            }
            return self::updateMembership($row, ['family_relationship' => $role]);
        }
        if (!self::updateMembership($row, ['end_date' => $today])) {
            return false;
        }
        return self::insertMembership((int) $row['family_id'], (int) $row['resident_id'], $role, $today, $row['notes']);
    }

    /** Hydrate the already locked row; native instance persistence handles audit and version. */
    private static function updateMembership(array $row, array $changes): bool
    {
        $member = new FamilyMember();
        FamilyMember::populateRecord($member, $row);
        foreach ($changes as $attribute => $value) {
            $member->setAttribute($attribute, $value);
        }
        return $member->updateForHeadSynchronization();
    }

    private static function insertMembership(int $family, int $resident, ?int $role, string $start, ?string $notes = null): bool
    {
        $member = new FamilyMember([
            'family_id' => $family, 'resident_id' => $resident,
            'family_relationship' => $role, 'start_date' => $start, 'notes' => $notes,
        ]);
        // Validate the internally generated row, then use the same audit behaviors.
        return $member->validate() && $member->insertForHeadSynchronization();
    }

    private static function checkMember(FamilyMember $record, ?array $before, array $after): bool
    {
        $today = date('Y-m-d');
        if (!(bool) $after['is_deleted']) {
            $family = self::row(Family::find()->byId($after['family_id']));
            $resident = self::row(Resident::find()->byId($after['resident_id']));
            if ($family === null || $resident === null) {
                return self::fail($record, 'resident_id', 'Family and resident must be active.');
            }
            $overlaps = self::rows(FamilyMember::find()->byResident((int) $after['resident_id'])
                ->overlappingPeriod($after['start_date'], $after['end_date'])->andWhere(['<>', 'id', $after['id']]));
            if ($overlaps !== []) {
                return self::fail($record, 'resident_id', 'The resident already has an overlapping family membership.');
            }
            if ((int) $after['family_relationship'] === FamilyRelationshipHelper::HEAD
                && ($after['end_date'] === null || $after['end_date'] > $today)
                && ($after['end_date'] !== null || ($after['start_date'] !== null && $after['start_date'] > $today))) {
                return self::fail($record, 'family_relationship', 'Current head membership must be open-ended and effective today.');
            }
        }
        foreach (self::ids([$before['family_id'] ?? null, $after['family_id']]) as $id) {
            $family = self::row(Family::find()->byId($id));
            if ($family === null) {
                continue;
            }
            $heads = self::rows(FamilyMember::find()->byFamily($id)->current($today)
                ->andWhere(['family_relationship' => FamilyRelationshipHelper::HEAD]));
            if ($family['head_id'] === null ? $heads !== [] : (count($heads) !== 1
                || (int) $heads[0]['resident_id'] !== (int) $family['head_id'])) {
                return self::fail($record, 'family_relationship', 'Change the family head through the family record.');
            }
        }
        return true;
    }
}
