<?php

namespace common\models;

use common\models\base\Education as BaseEducation;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Education extends BaseEducation
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['residents'];
    }

}
