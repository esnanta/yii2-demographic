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

}
