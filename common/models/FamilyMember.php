<?php

namespace common\models;

use common\models\base\FamilyMember as BaseFamilyMember;
use common\helpers\FamilyRelationshipHelper;
use Yii;
use common\components\FamilyMembershipSynchronizer;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class FamilyMember extends BaseFamilyMember
{
    public static function selectedReferenceOptions($id): array
    {
        if ((!is_int($id) && !is_string($id))
            || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return [];
        }
        $row = static::referenceQuery()->byId((int) $id)->asArray()->one();
        return $row === null ? [] : [$row['id'] => self::referenceLabel($row)];
    }

    public static function searchReferences(string $term, int $page = 1): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2 || mb_strlen($term) > 100 || $page < 1 || $page > 1000) {
            return ['results' => [], 'pagination' => ['more' => false]];
        }
        $query = static::referenceQuery();
        if (preg_match('/^#[1-9][0-9]*$/D', $term) && filter_var(substr($term, 1), FILTER_VALIDATE_INT) !== false) {
            $query->byId((int) substr($term, 1));
        } else {
            $query->andWhere(['or',
                ['like', 'r.resident_name', $term],
                ['like', 'r.identity_number', $term],
                ['like', 'f.family_register_number', $term],
            ]);
        }
        $rows = $query->orderBy(['r.resident_name' => SORT_ASC, 'fm.id' => SORT_ASC])
            ->offset(($page - 1) * 20)->limit(21)->asArray()->all();
        return [
            'results' => array_map(static fn ($row) => [
                'id' => (string) $row['id'],
                'text' => self::referenceLabel($row),
            ], array_slice($rows, 0, 20)),
            'pagination' => ['more' => $page < 1000 && count($rows) > 20],
        ];
    }

    private static function referenceQuery(): \common\models\query\FamilyMemberQuery
    {
        return static::find()->alias('fm')
            ->innerJoin(['r' => Resident::tableName()], '[[r.id]] = [[fm.resident_id]]')
            ->innerJoin(['f' => Family::tableName()], '[[f.id]] = [[fm.family_id]]')
            ->andWhere(['r.is_deleted' => 0, 'f.is_deleted' => 0])
            ->select(['fm.id', 'r.resident_name', 'r.identity_number', 'f.family_register_number', 'fm.family_id']);
    }

    private static function referenceLabel(array $row): string
    {
        $resident = $row['resident_name'] . ($row['identity_number'] ? ' (' . $row['identity_number'] . ')' : '');
        $family = $row['family_register_number'] ?: '#' . $row['family_id'];
        return $resident . ' - ' . $family . ' (#' . $row['id'] . ')';
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['family_relationship', 'in', 'range' => array_keys(FamilyRelationshipHelper::getList())],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['end_date', 'validatePeriodOrder'],
            ['resident_id', 'validateMembershipOverlap'],
        ]);
    }

    public function validatePeriodOrder(string $attribute): void
    {
        if (!$this->hasErrors('start_date') && $this->start_date !== null
            && $this->end_date !== null && $this->end_date <= $this->start_date) {
            $this->addError($attribute, Yii::t('common', 'End date must be after start date.'));
        }
    }

    public function validateMembershipOverlap(string $attribute): void
    {
        if ($this->hasErrors('family_id') || $this->hasErrors('start_date') || $this->hasErrors('end_date')) {
            return;
        }

        $query = static::find()->byResident((int) $this->resident_id)
            ->overlappingPeriod($this->start_date, $this->end_date);
        if (!$this->getIsNewRecord()) {
            $query->andWhere(['<>', 'id', $this->getOldPrimaryKey()]);
        }
        if ($query->exists()) {
            $this->addError($attribute, Yii::t('common', 'The resident already has an overlapping family membership.'));
        }
    }

    public function canTransfer(): bool
    {
        return !$this->getIsNewRecord() && !(bool) $this->is_deleted
            && $this->end_date === null
            && (int) $this->family_relationship !== FamilyRelationshipHelper::HEAD
            && ($this->start_date === null || $this->start_date < date('Y-m-d'));
    }

    /** Close an ordinary membership and create its successor atomically. */
    public function transferTo(int $familyId, string $date, ?int $relationship = null): bool
    {
        $this->clearErrors();
        $parsed = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            $this->addError('end_date', Yii::t('common', 'Transfer date must be a valid date no later than today.'));
            return false;
        }
        if ($this->getIsNewRecord() || $familyId < 1
            || $relationship === FamilyRelationshipHelper::HEAD
            || ($relationship !== null && !array_key_exists($relationship, FamilyRelationshipHelper::getList()))) {
            $this->addError('family_id', Yii::t('common', 'Only an open ordinary membership can be transferred to another family.'));
            return false;
        }

        $transaction = static::getDb()->beginTransaction();
        try {
            $db = static::getDb();
            $command = static::find()->byId($this->getOldPrimaryKey())->createCommand($db);
            $row = $db->createCommand($command->getRawSql() . ' FOR UPDATE')->queryOne();
            if (!$row || (int) $row['family_id'] === $familyId || $row['end_date'] !== null
                || (int) $row['family_relationship'] === FamilyRelationshipHelper::HEAD
                || ($row['start_date'] !== null && $row['start_date'] >= $date)) {
                $this->addError('family_id', Yii::t('common', 'Only an open ordinary membership can be transferred to another family.'));
                $transaction->rollBack();
                return false;
            }

            if (!$this->matchesLockVersion($row['verlock'])) {
                $this->addError('family_id', Yii::t('common', 'The membership has changed. Reload the record before transferring.'));
                $transaction->rollBack();
                return false;
            }

            // Reject stale identities or a concurrent change to the source membership.
            foreach (['family_id', 'resident_id', 'family_relationship', 'start_date', 'end_date'] as $attribute) {
                if ((string) $row[$attribute] !== (string) $this->getOldAttribute($attribute)) {
                    $this->addError('family_id', Yii::t('common', 'The membership has changed. Reload the record before transferring.'));
                    $transaction->rollBack();
                    return false;
                }
            }
            $source = new self();
            static::populateRecord($source, $row);
            $source->afterFind();
            $source->end_date = $date;
            $target = new self([
                'family_id' => $familyId,
                'resident_id' => $row['resident_id'],
                'family_relationship' => $relationship,
                'start_date' => $date,
                'notes' => $row['notes'],
            ]);
            if (!$source->closeForTransfer() || !$target->save()) {
                $this->addErrors($source->getErrors());
                $this->addErrors($target->getErrors());
                $transaction->rollBack();
                return false;
            }
            $transaction->commit();
            $this->setAttributes($source->getAttributes(), false);
            $this->setOldAttributes($source->getOldAttributes());
            return true;
        } catch (\Throwable $exception) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            throw $exception;
        }
    }

    public function insert($runValidation = true, $attributes = null)
    {
        return FamilyMembershipSynchronizer::mutate($this, fn () => parent::insert($runValidation, $attributes));
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        // Ordinary updates may annotate a membership, but cannot rewrite its history.
        $changed = false;
        foreach (['family_id', 'resident_id', 'family_relationship', 'start_date', 'end_date'] as $attribute) {
            $value = $this->getAttribute($attribute);
            $oldValue = $this->getOldAttribute($attribute);
            if ((!is_int($value) && !is_string($value) && $value !== null)
                || ($value === null) !== ($oldValue === null)
                || (string) $value !== (string) $oldValue) {
                $changed = true;
                $this->addError($attribute, Yii::t('common', 'Membership history cannot be changed through ordinary updates.'));
            }
        }
        if ($changed) {
            return false;
        }
        // Restrict the write even when validation is explicitly disabled.
        return FamilyMembershipSynchronizer::mutate($this, fn () => parent::update($runValidation,
            $attributeNames === null ? ['notes', 'updated_at', 'updated_by'] : array_values(array_intersect($attributeNames, ['notes', 'updated_at', 'updated_by']))),
            static fn () => throw new \yii\db\StaleObjectException('The object being updated is outdated.'));
    }

    /** Only the locked, transactional transfer workflow may close its source period. */
    private function closeForTransfer(): bool
    {
        return FamilyMembershipSynchronizer::mutate($this, fn () => parent::update(true, ['end_date', 'updated_at', 'updated_by'])) !== false;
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
            return $this->refresh();
        });
    }

    /** @internal Persist a locked head membership change without recursively reconciling the header. */
    public function updateForHeadSynchronization(): bool
    {
        if ($this->getIsNewRecord() || !static::getDb()->getTransaction()?->getIsActive()) {
            throw new \LogicException('Head synchronization requires a persisted record and an active transaction.');
        }
        $dirty = $this->getDirtyAttributes();
        if ($dirty === [] || array_diff(array_keys($dirty), ['family_relationship', 'end_date']) !== []) {
            return false;
        }
        return parent::update(false, array_merge(array_keys($dirty), ['updated_at', 'updated_by'])) === 1;
    }

    /** @internal Used only by the transactional header synchronizer. */
    public function insertForHeadSynchronization(): bool
    {
        if (!$this->getIsNewRecord() || !static::getDb()->getTransaction()?->getIsActive()) {
            throw new \LogicException('Head synchronization requires a new record and an active transaction.');
        }
        return parent::insert(false);
    }
}
