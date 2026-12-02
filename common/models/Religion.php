<?php

namespace common\models;

use common\models\base\Religion as BaseReligion;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Religion extends BaseReligion
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['residents'];
    }

}
