<?php

namespace common\helpers;

use Yii;

final class DemographicEventCodeHelper
{
    public static function movementScopes(): array
    {
        return [
            1 => Yii::t('common', 'Within Same Village'),
            2 => Yii::t('common', 'Inter-Village (Same District)'),
            3 => Yii::t('common', 'Inter-District (Same Regency/City)'),
            4 => Yii::t('common', 'Inter-Regency/City'),
            5 => Yii::t('common', 'Inter-Province'),
        ];
    }

    public static function moveReasons(): array
    {
        return [
            1 => Yii::t('common', 'Work'),
            2 => Yii::t('common', 'Education'),
            3 => Yii::t('common', 'Security'),
            4 => Yii::t('common', 'Health'),
            5 => Yii::t('common', 'Housing'),
            6 => Yii::t('common', 'Family'),
            7 => Yii::t('common', 'Other'),
        ];
    }

    public static function movementKinds(): array
    {
        return [
            1 => Yii::t('common', 'Head of Family Only'),
            2 => Yii::t('common', 'Head of Family and All Family Members'),
            3 => Yii::t('common', 'Head of Family and Some Family Members'),
            4 => Yii::t('common', 'Family Members Only'),
        ];
    }

    public static function familyRegisterStatuses(): array
    {
        return [
            1 => Yii::t('common', 'Join Existing Family Register'),
            2 => Yii::t('common', 'Create New Family Register'),
            3 => Yii::t('common', 'Keep Existing Family Register Number'),
        ];
    }

    public static function birthTypes(): array
    {
        return [
            1 => Yii::t('common', 'Normal'),
            2 => Yii::t('common', 'Caesarean'),
            3 => Yii::t('common', 'Twin'),
            4 => Yii::t('common', 'Other'),
        ];
    }

    public static function label(array $options, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_int($value) && !is_string($value)) {
            return Yii::t('common', 'Invalid code');
        }
        return $options[$value] ?? Yii::t('common', 'Unknown code: {code}', ['code' => $value]);
    }

    public static function withCurrent(array $options, mixed $value): array
    {
        if ((is_int($value) || is_string($value)) && $value !== '' && !array_key_exists($value, $options)) {
            $options[$value] = self::label($options, $value);
        }
        return $options;
    }
}
