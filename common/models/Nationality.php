<?php

namespace common\models;

use common\models\base\Nationality as BaseNationality;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Nationality extends BaseNationality
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['residents'];
    }

    public static function referenceOptions(): array
    {
        return static::find()->select(['title', 'id'])
            ->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])
            ->indexBy('id')->column();
    }
}
