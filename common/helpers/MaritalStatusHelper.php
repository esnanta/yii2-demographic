<?php

namespace common\helpers;

use Yii;

/**
 * Stable internal codes for demographic records.
 * Do not renumber codes once persisted.
 */
final class MaritalStatusHelper
{
    public const NEVER_MARRIED = 1;
    public const MARRIED = 2;
    public const DIVORCED = 3;
    public const WIDOWED = 4;

    public static function getList(): array
    {
        return [
            self::NEVER_MARRIED => Yii::t('common', 'Never married'),
            self::MARRIED => Yii::t('common', 'Married'),
            self::DIVORCED => Yii::t('common', 'Divorced'),
            self::WIDOWED => Yii::t('common', 'Widowed'),
        ];
    }

    public static function getLabel(int $code): ?string
    {
        return self::getList()[$code] ?? null;
    }
}
