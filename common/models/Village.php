<?php

namespace common\models;

use common\models\base\Village as BaseVillage;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Village extends BaseVillage
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['families'];
    }

}
