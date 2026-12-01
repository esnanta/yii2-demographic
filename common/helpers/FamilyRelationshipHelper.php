<?php

namespace common\helpers;

use Yii;

/**
 * Stable internal codes for demographic records.
 * Do not renumber codes once persisted.
 */
final class FamilyRelationshipHelper
{
    public const HEAD = 1;
    public const HUSBAND = 2;
    public const WIFE = 3;
    public const CHILD = 4;
    public const CHILD_IN_LAW = 5;
    public const GRANDCHILD = 6;
    public const PARENT = 7;
    public const PARENT_IN_LAW = 8;
    public const OTHER_RELATIVE = 9;
    public const DOMESTIC_WORKER = 10;
    public const OTHER = 11;

    public static function getList(): array
    {
        return [
            self::HEAD => Yii::t('common', 'Head of family'),
            self::HUSBAND => Yii::t('common', 'Husband'),
            self::WIFE => Yii::t('common', 'Wife'),
            self::CHILD => Yii::t('common', 'Child'),
            self::CHILD_IN_LAW => Yii::t('common', 'Child-in-law'),
            self::GRANDCHILD => Yii::t('common', 'Grandchild'),
            self::PARENT => Yii::t('common', 'Parent'),
            self::PARENT_IN_LAW => Yii::t('common', 'Parent-in-law'),
            self::OTHER_RELATIVE => Yii::t('common', 'Other relative'),
            self::DOMESTIC_WORKER => Yii::t('common', 'Domestic worker'),
            self::OTHER => Yii::t('common', 'Other'),
        ];
    }

    public static function getLabel(int $code): ?string
    {
        return self::getList()[$code] ?? null;
    }
}
