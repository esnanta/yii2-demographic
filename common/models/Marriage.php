<?php

namespace common\models;

use common\models\base\Marriage as BaseMarriage;
use Yii;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Marriage extends BaseMarriage
{
    private const EVENT_DATES = [
        'proposal_date', 'engagement_date', 'marriage_date', 'reception_date', 'divorce_date',
    ];

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            [['groom_id', 'bride_id'], 'integer', 'min' => 1],
            ['groom_id', 'validateParties', 'skipOnEmpty' => false],
            [self::EVENT_DATES, 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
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
}
