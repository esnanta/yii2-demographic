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
        $rules = parent::rules();
        // Existing active records may retain unchanged references that were later archived.
        foreach ($rules as &$rule) {
            if ($rule[1] !== 'exist' || count($rule[0]) !== 1
                || !in_array($rule[0][0], ['family_member_id', 'informant_id'], true)) {
                continue;
            }
            $attribute = $rule[0][0];
            $rule['filter'] = function (\yii\db\ActiveQuery $query) use ($attribute): void {
                $value = $this->$attribute;
                $old = $this->getOldAttribute($attribute);
                if (!$this->getIsNewRecord() && !(bool) $this->getOldAttribute('is_deleted')
                    && $old !== null && (is_int($value) || is_string($value))
                    && (string) $value === (string) $old) {
                    $query->withDeleted();
                }
            };
        }
        unset($rule);

        return array_merge($rules, [
            ['resident_id', 'integer', 'min' => 1],
            ['issued_date', 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true, 'min' => '1000-01-01'],
            [['death_date', 'burial_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['death_time', 'match', 'pattern' => '/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?(?![\s\S])/'],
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
        return ResidentStatusSynchronizer::mutate($this, fn (?array $before) =>
            $before !== null && $this->validateMarriageChronology($before['resident_id'], $before['death_date'])
                && $this->restoreValidated());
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
        return ResidentStatusSynchronizer::mutate($this, fn () =>
            $this->validateMarriageChronology($this->resident_id, $this->death_date)
                && parent::insert($runValidation, $attributes));
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        return ResidentStatusSynchronizer::mutate($this, function (?array $before) use ($runValidation, $attributeNames) {
            if ($before === null) {
                return false;
            }
            $this->clearErrors();
            // Reject identity changes even when validation is skipped or the write is restricted.
            if (!(is_int($this->resident_id) || is_string($this->resident_id))
                || (string) $this->resident_id !== (string) $before['resident_id']) {
                $this->addError('resident_id', Yii::t('common', 'The resident of a recorded death cannot be changed.'));
                return false;
            }
            // Compare the values that will actually be persisted by a restricted update.
            $values = array_replace($before, $this->getDirtyAttributes($attributeNames));
            if (!$this->validateMarriageChronology($values['resident_id'], $values['death_date'])) {
                return false;
            }
            return parent::update($runValidation, $attributeNames);
        },
            static fn () => throw new \yii\db\StaleObjectException('The object being updated is outdated.'));
    }

    /**
     * Check actual legal events under the locks acquired by the status synchronizer.
     * This persistence guard also applies when ordinary model validation is skipped.
     */
    private function validateMarriageChronology(mixed $residentId, mixed $deathDate): bool
    {
        // Validate the calendar date before passing it to a SQL DATE comparison.
        $parsed = is_string($deathDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $deathDate)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $deathDate) : false;
        if (!$parsed || $parsed->format('Y-m-d') !== $deathDate || $deathDate < '1000-01-01') {
            $this->addError('death_date', Yii::t('common', 'Death date must be a valid date.'));
            return false;
        }

        // Ordinary resident validators handle malformed identities.
        $id = filter_var($residentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return true;
        }

        $query = Marriage::find()->byResident($id)->andWhere(['or',
            ['>', 'marriage_date', $deathDate],
            ['>', 'divorce_date', $deathDate],
        ]);
        $db = static::getDb();
        $command = $query->createCommand($db);
        if ($db->createCommand($command->getRawSql() . ' FOR UPDATE')->queryOne() !== false) {
            $this->addError('death_date', Yii::t('common', 'Death date cannot precede a recorded marriage or divorce date.'));
            return false;
        }
        return true;
    }

    public function softDelete(): bool
    {
        return ResidentStatusSynchronizer::mutate($this, fn () => parent::softDelete());
    }
}
