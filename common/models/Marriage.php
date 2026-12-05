<?php

namespace common\models;

use common\models\base\Marriage as BaseMarriage;
use Yii;
use common\components\ResidentStatusSynchronizer;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Marriage extends BaseMarriage
{
    private const EVENT_DATES = [
        'proposal_date', 'engagement_date', 'marriage_date', 'reception_date', 'divorce_date',
    ];

    private const BUSINESS_ATTRIBUTES = [
        'groom_id', 'bride_id', 'groom_name', 'bride_name',
        'proposal_date', 'proposal_place', 'engagement_date', 'engagement_place',
        'marriage_date', 'reception_date', 'reception_place', 'divorce_date', 'notes',
    ];

    /** Presentation hint based on the loaded state; writes use the locked persisted row. */
    public function editableHistoryAttributes(): array
    {
        return $this->getIsNewRecord() ? self::BUSINESS_ATTRIBUTES
            : self::editableForState($this->getOldAttributes());
    }

    private static function editableForState(array $row): array
    {
        if ($row['divorce_date'] !== null) {
            return ['notes'];
        }
        if ($row['marriage_date'] !== null) {
            return ['reception_date', 'reception_place', 'notes'];
        }
        return array_values(array_diff(self::BUSINESS_ATTRIBUTES, ['divorce_date']));
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            [['groom_id', 'bride_id'], 'integer', 'min' => 1],
            ['groom_id', 'validateParties', 'skipOnEmpty' => false],
            [self::EVENT_DATES, 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['marriage_date', 'validateMarriageDate'],
            ['divorce_date', 'validateDivorceDate'],
            ['marriage_date', 'validateChronology', 'skipOnEmpty' => false],
        ]);
    }

    public function validateParties(string $attribute): void
    {
        if ($this->hasErrors('bride_id')) {
            return;
        }
        if ($this->groom_id === null && $this->bride_id === null) {
            $this->addError($attribute, Yii::t('common', 'At least one marriage party must be a registered resident.'));
        } elseif ($this->groom_id !== null && $this->bride_id !== null
            && (int) $this->groom_id === (int) $this->bride_id) {
            $this->addError($attribute, Yii::t('common', 'Marriage parties must be different residents.'));
        }
    }

    public function validateMarriageDate(string $attribute): void
    {
        if ($this->marriage_date > date('Y-m-d')) {
            $this->addError($attribute, Yii::t('common', 'Legal marriage date cannot be in the future.'));
        }
    }

    public function validateDivorceDate(string $attribute): void
    {
        if ($this->divorce_date > date('Y-m-d')) {
            $this->addError($attribute, Yii::t('common', 'Divorce date cannot be in the future.'));
        }
    }

    public function validateChronology(string $attribute): void
    {
        // Compare known dates only; a missing date is not evidence of an event.
        $previous = null;
        foreach (self::EVENT_DATES as $dateAttribute) {
            if ($this->hasErrors($dateAttribute) || $this->$dateAttribute === null) {
                continue;
            }
            if ($previous !== null && $this->$dateAttribute < $this->$previous) {
                $this->addError($dateAttribute, Yii::t('common', '{event} cannot precede {previous}.', [
                    'event' => $this->getAttributeLabel($dateAttribute),
                    'previous' => $this->getAttributeLabel($previous),
                ]));
            }
            $previous = $dateAttribute;
        }
    }

    /** Advisory eligibility; the requested date and locked source are checked by divorce(). */
    public function canDivorce(): bool
    {
        return !$this->getIsNewRecord() && !(bool) $this->is_deleted
            && $this->marriage_date !== null && $this->marriage_date <= date('Y-m-d')
            && $this->divorce_date === null;
    }

    /** Record a divorce without rewriting the marriage or saving unrelated changes. */
    public function divorce(string $divorceDate): bool
    {
        $this->clearErrors();
        $parsed = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $divorceDate)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $divorceDate) : false;
        if (!$parsed || $parsed->format('Y-m-d') !== $divorceDate || $divorceDate > date('Y-m-d')) {
            $this->addError('divorce_date', Yii::t('common', 'Divorce date must be a valid date no later than today.'));
            return false;
        }
        if (!$this->canDivorce()) {
            $this->addError('divorce_date', Yii::t('common', 'Only a confirmed marriage without a recorded divorce can be divorced.'));
            return false;
        }
        if ($this->getDirtyAttributes() !== []) {
            $this->addError('divorce_date', Yii::t('common', 'Reload the marriage record before recording a divorce.'));
            return false;
        }

        $result = ResidentStatusSynchronizer::mutate($this, function (?array $before) use ($divorceDate): bool {
            if ($before === null || (bool) $before['is_deleted'] || $before['marriage_date'] === null
                || $before['marriage_date'] > date('Y-m-d') || $before['divorce_date'] !== null) {
                $this->addError('divorce_date', Yii::t('common', 'The marriage has changed. Reload the record before recording a divorce.'));
                return false;
            }

            // Compare business attributes, not audit timestamps or driver-specific integer types.
            foreach (['groom_id', 'bride_id', 'groom_name', 'bride_name', 'proposal_date', 'proposal_place',
                'engagement_date', 'engagement_place', 'marriage_date', 'reception_date', 'reception_place',
                'divorce_date', 'notes'] as $attribute) {
                $old = $this->getOldAttribute($attribute);
                $persisted = $before[$attribute];
                if (($old === null) !== ($persisted === null) || (string) $old !== (string) $persisted) {
                    $this->addError('divorce_date', Yii::t('common', 'The marriage has changed. Reload the record before recording a divorce.'));
                    return false;
                }
            }

            // Read current death records under the same locks used for status synchronization.
            // Same-day divorce/death remains ambiguous under the existing date-only status policy.
            foreach (['groom_id', 'bride_id'] as $attribute) {
                if ($before[$attribute] !== null) {
                    $death = ResidentStatusSynchronizer::deathDate((int) $before[$attribute]);
                    if ($death !== null && $death < $divorceDate) {
                        $this->addError('divorce_date', Yii::t('common', 'Divorce date cannot follow the recorded death of a marriage party.'));
                        return false;
                    }
                }
            }

            $this->restoreAttributeState($before, $before);
            $this->divorce_date = $divorceDate;
            if (!$this->validate()) {
                return false;
            }

            // The surrounding synchronizer owns the transaction and will update resident statuses.
            return parent::update(false, ['divorce_date', 'updated_at', 'updated_by']) === 1;
        });

        if (!$result && !$this->hasErrors()) {
            $this->addError('divorce_date', Yii::t('common', 'The marriage has changed. Reload the record before recording a divorce.'));
        }
        return $result;
    }

    public function insert($runValidation = true, $attributes = null)
    {
        return ResidentStatusSynchronizer::mutate($this, function () use ($runValidation, $attributes) {
            if ($runValidation && !$this->validate($attributes)) {
                return false;
            }
            $values = $this->getAttributes($attributes);
            if (!$this->validateDeathChronology($values)) {
                return false;
            }
            return parent::insert(false, $attributes);
        });
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        return ResidentStatusSynchronizer::mutate($this, function (?array $before) use ($runValidation, $attributeNames) {
            $this->clearErrors();
            if ($before === null || (bool) $before['is_deleted']) {
                $this->addError('marriage_date', Yii::t('common', 'Unable to save the marriage record. Reload and try again.'));
                return false;
            }

            // Reject stale business state before applying the current history policy.
            // Require a complete loaded record; partial records cannot establish this contract.
            $old = $this->getOldAttributes();
            foreach (self::BUSINESS_ATTRIBUTES as $attribute) {
                if (!array_key_exists($attribute, $old)
                    || !self::sameHistoryValue($attribute, $old[$attribute], $before[$attribute])) {
                    $this->addError('marriage_date', Yii::t('common', 'The marriage record has changed. Reload and try again.'));
                    return false;
                }
            }

            $editable = self::editableForState($before);
            foreach (array_diff(self::BUSINESS_ATTRIBUTES, $editable) as $attribute) {
                if (!self::sameHistoryValue($attribute, $this->getAttribute($attribute), $before[$attribute])) {
                    $this->addError($attribute, Yii::t('common', 'Marriage history cannot be changed through ordinary updates.'));
                }
            }
            if ($this->hasErrors()) {
                return false;
            }

            // Write only permitted business attributes and audit fields, even with save(false).
            // Rebase onto the locked row so excluded attributes cannot influence validation.
            $requested = $this->getAttributes($editable);
            $write = $attributeNames === null ? $editable : array_values(array_intersect($editable, $attributeNames));
            $this->restoreAttributeState($before, $before);
            foreach ($write as $attribute) {
                $this->setAttribute($attribute, $requested[$attribute]);
            }
            if ($runValidation && !$this->validate()) {
                return false;
            }
            if (!$this->validateDeathChronology($this->getAttributes())) {
                return false;
            }
            return parent::update(false, array_merge($write, ['updated_at', 'updated_by']));
        }, function (): bool {
            $this->clearErrors();
            $this->addError('marriage_date', Yii::t('common', 'The marriage record has changed. Reload and try again.'));
            return false;
        });
    }

    /** Check legal event dates against current deaths inside the status transaction. */
    private function validateDeathChronology(array $values): bool
    {
        $valid = true;
        foreach (['groom_id', 'bride_id'] as $party) {
            $id = filter_var($values[$party] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                continue;
            }
            $death = ResidentStatusSynchronizer::deathDate($id);
            if ($death === null) {
                continue;
            }
            foreach ([
                'marriage_date' => 'Legal marriage date cannot follow the recorded death of a marriage party.',
                'divorce_date' => 'Divorce date cannot follow the recorded death of a marriage party.',
            ] as $attribute => $message) {
                $date = $values[$attribute] ?? null;
                if (is_string($date) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)
                    && $date > $death) {
                    $this->addError($attribute, Yii::t('common', $message));
                    $valid = false;
                }
            }
        }
        return $valid;
    }

    private static function sameHistoryValue(string $attribute, mixed $value, mixed $persisted): bool
    {
        if ($value === $persisted) {
            return true;
        }
        // HTML forms submit IDs as strings and nullable values as empty strings.
        if ($persisted === null && $value === '' && !in_array($attribute, ['groom_name', 'bride_name'], true)) {
            return true;
        }
        return in_array($attribute, ['groom_id', 'bride_id'], true)
            && (is_int($value) || is_string($value))
            && (is_int($persisted) || is_string($persisted))
            && (string) $value === (string) $persisted;
    }

    public function softDelete(): bool
    {
        return ResidentStatusSynchronizer::mutate($this, fn () => parent::softDelete());
    }

    public function restore(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }
        $this->clearErrors();
        return ResidentStatusSynchronizer::mutate($this, function (?array $before) {
            if ($before === null || !$this->validateDeathChronology($before)) {
                return false;
            }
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
            return $this->refresh();
        });
    }
}
