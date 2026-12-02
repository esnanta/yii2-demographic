<?php

namespace common\models;

use common\models\base\Regency as BaseRegency;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Regency extends BaseRegency
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['families', 'districts'];
    }

}
