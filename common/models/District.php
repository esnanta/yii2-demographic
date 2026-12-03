<?php

namespace common\models;

use common\models\base\District as BaseDistrict;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class District extends BaseDistrict
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['families', 'villages'];
    }

    public static function referenceOptions(): array
    {
        return static::find()->select(['title', 'id'])
            ->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])
            ->indexBy('id')->column();
    }
}
