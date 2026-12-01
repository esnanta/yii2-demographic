<?php

namespace common\helpers;

use Yii;

/**
 * Stable internal codes for demographic records.
 * Do not renumber codes once persisted.
 */
final class SexCodeHelper
{
    public const MALE = 1;
    public const FEMALE = 2;

    public static function getList(): array
    {
        return [
            self::MALE => Yii::t('common', 'Male'),
            self::FEMALE => Yii::t('common', 'Female'),
        ];
    }

    public static function getLabel(int $code): ?string
    {
        return self::getList()[$code] ?? null;
    }
}
