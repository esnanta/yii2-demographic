<?php

namespace backend\components;

use common\base\BaseActiveRecord;
use Yii;

final class SelectedReferenceOptions
{
    public static function forAttribute(BaseActiveRecord $model, string $attribute, bool $allowed, callable $lookup): array
    {
        if (!$allowed) {
            return [];
        }
        $value = $model->$attribute;
        $options = $lookup($value);
        if ($options === [] && !$model->isNewRecord
            && (is_int($value) || is_string($value))
            && filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false
            && (string) $value === (string) $model->getOldAttribute($attribute)) {
            $options[$value] = Yii::t('common', 'Unavailable reference: #{id}', ['id' => $value]);
        }
        return $options;
    }
}
