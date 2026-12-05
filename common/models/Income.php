<?php

namespace common\models;

use common\models\base\Income as BaseIncome;
use Yii;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Income extends BaseIncome
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['residents'];
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            [['min_amount', 'max_amount'], 'integer', 'min' => 0, 'max' => PHP_INT_MAX],
            ['max_amount', 'compare', 'compareAttribute' => 'min_amount', 'operator' => '>=', 'type' => 'number'],
            ['min_amount', 'validateRangeOverlap'],
        ]);
    }

    public function validateRangeOverlap(string $attribute): void
    {
        if ($this->hasErrors('min_amount') || $this->hasErrors('max_amount')) {
            return;
        }

        $query = static::find()->overlappingRange(
            (int) $this->min_amount,
            $this->max_amount === null ? null : (int) $this->max_amount
        );
        if (!$this->getIsNewRecord()) {
            $query->andWhere(['<>', 'id', $this->getOldPrimaryKey()]);
        }
        if ($query->exists()) {
            $this->addError($attribute, Yii::t('common', 'The income range overlaps an existing active range.'));
        }
    }

    public function restore(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        $this->clearErrors();
        // Validate the persisted range, not unsaved corrections to its boundaries.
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
    }

    public static function referenceOptions(): array
    {
        return static::find()->select(['title', 'id'])
            ->orderBy(['min_amount' => SORT_ASC, 'id' => SORT_ASC])
            ->indexBy('id')->column();
    }
}
