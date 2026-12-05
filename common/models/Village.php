<?php

namespace common\models;

use common\models\base\Village as BaseVillage;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Village extends BaseVillage
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['families'];
    }

    public function restore(): bool
    {
        if ($this->getIsNewRecord() || !(bool) $this->getOldAttribute('is_deleted')) {
            return false;
        }

        $this->clearErrors();
        // Restore the persisted hierarchy, not unsaved changes to the parent reference.
        $record = static::find()->deleted()->byId($this->getOldPrimaryKey())->one();
        if ($record === null) {
            return false;
        }
        if (!District::find()->byId($record->district_id)->exists()) {
            $this->addError('district_id', \Yii::t('common', 'The parent geographic reference is not active.'));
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
            ->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])
            ->indexBy('id')->column();
    }

    public static function referenceOptionsByDistrict($parentId): array
    {
        if ((!is_int($parentId) && !is_string($parentId))
            || filter_var($parentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || !District::find()->byId((int) $parentId)->exists()) {
            return [];
        }

        return static::find()->andWhere(['district_id' => (int) $parentId])
            ->select(['title', 'id'])
            ->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])
            ->indexBy('id')->column();
    }
}
