<?php

namespace common\helpers;

use Yii;

/**
 * Stable internal codes for recorded life status.
 * Do not renumber codes once persisted.
 */
final class LifeStatusHelper
{
    public const ALIVE = 1;
    public const DECEASED = 2;

    public static function getList(): array
    {
        return [
            self::ALIVE => Yii::t('common', 'Alive'),
            self::DECEASED => Yii::t('common', 'Deceased'),
        ];
    }

    public static function getLabel(int $code): ?string
    {
        return self::getList()[$code] ?? null;
    }
}
