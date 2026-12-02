<?php

namespace common\models;

use common\models\base\Province as BaseProvince;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Province extends BaseProvince
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['families', 'regencies'];
    }

}
