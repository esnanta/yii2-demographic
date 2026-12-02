<?php

namespace common\models;

use common\models\base\Occupation as BaseOccupation;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Occupation extends BaseOccupation
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['residents'];
    }

}
