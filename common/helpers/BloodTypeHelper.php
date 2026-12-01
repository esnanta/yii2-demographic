<?php

namespace common\helpers;

use Yii;

/**
 * Stable internal codes for demographic records.
 * Do not renumber codes once persisted.
 */
final class BloodTypeHelper
{
    public const A = 1;
    public const B = 2;
    public const AB = 3;
    public const O = 4;
    public const A_POSITIVE = 5;
    public const A_NEGATIVE = 6;
    public const B_POSITIVE = 7;
    public const B_NEGATIVE = 8;
    public const AB_POSITIVE = 9;
    public const AB_NEGATIVE = 10;
    public const O_POSITIVE = 11;
    public const O_NEGATIVE = 12;
    public const UNKNOWN = 13;

    public static function getList(): array
    {
        return [
            self::A => Yii::t('common', 'A'),
            self::B => Yii::t('common', 'B'),
            self::AB => Yii::t('common', 'AB'),
            self::O => Yii::t('common', 'O'),
            self::A_POSITIVE => Yii::t('common', 'A+'),
            self::A_NEGATIVE => Yii::t('common', 'A-'),
            self::B_POSITIVE => Yii::t('common', 'B+'),
            self::B_NEGATIVE => Yii::t('common', 'B-'),
            self::AB_POSITIVE => Yii::t('common', 'AB+'),
            self::AB_NEGATIVE => Yii::t('common', 'AB-'),
            self::O_POSITIVE => Yii::t('common', 'O+'),
            self::O_NEGATIVE => Yii::t('common', 'O-'),
            self::UNKNOWN => Yii::t('common', 'Unknown'),
        ];
    }

    public static function getLabel(int $code): ?string
    {
        return self::getList()[$code] ?? null;
    }
}
