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

    public function insert($runValidation = true, $attributes = null)
    {
        return $this->writeRange(fn () => parent::insert($runValidation, $attributes));
    }

    public function update($runValidation = true, $attributeNames = null)
    {
        $rangeAttributes = array_intersect(['min_amount', 'max_amount'], $attributeNames ?? ['min_amount', 'max_amount']);
        if ($this->getDirtyAttributes($rangeAttributes) === []) {
            return parent::update($runValidation, $attributeNames);
        }
        return $this->writeRange(fn () => parent::update($runValidation, $attributeNames));
    }

    public function restore(): bool
    {
        return $this->writeRange(fn () => $this->restorePersistedRange());
    }

    /**
     * Check the actual written range before committing, using current locking reads.
     * Concurrent overlapping writes must either observe each other or conflict on locks,
     * including when the table initially has no active ranges.
     */
    private function writeRange(callable $write): mixed
    {
        $db = static::getDb();
        $attributes = $this->captureAttributeState();
        $old = $this->getIsNewRecord() ? null : $this->getOldAttributes();
        $transaction = $db->beginTransaction();
        try {
            $result = $write();
            if ($result !== false) {
                $query = static::find()->withDeleted()->byId($this->getOldPrimaryKey());
                $row = $db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryOne();
                if ($row === false) {
                    throw new \RuntimeException('Income range disappeared during mutation.');
                }
                if (!(bool) $row['is_deleted']) {
                    $min = (int) $row['min_amount'];
                    $max = $row['max_amount'] === null ? null : (int) $row['max_amount'];
                    if ($min < 0 || ($max !== null && $max < $min)) {
                        $this->addError('min_amount', Yii::t('common', 'Invalid income range.'));
                        $result = false;
                    } else {
                        $query = static::find()->overlappingRange($min, $max)
                            ->andWhere(['<>', 'id', $row['id']])->limit(1);
                        if ($db->createCommand($query->createCommand($db)->getRawSql() . ' FOR UPDATE')->queryOne() !== false) {
                            $this->addError('min_amount', Yii::t('common', 'The income range overlaps an existing active range.'));
                            $result = false;
                        }
                    }
                }
            }
            if ($result === false) {
                $transaction->rollBack();
                $this->restoreAttributeState($attributes, $old);
                return false;
            }
            $transaction->commit();
            return $result;
        } catch (\Throwable $exception) {
            if ($transaction->getIsActive()) {
                $transaction->rollBack();
            }
            $this->restoreAttributeState($attributes, $old);
            throw $exception;
        }
    }

    private function restorePersistedRange(): bool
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
