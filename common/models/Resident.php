<?php

namespace common\models;

use common\models\base\Resident as BaseResident;
use yii\db\ActiveQuery;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Resident extends BaseResident
{
    public function getDisabilities(): ActiveQuery
    {
        return $this->hasMany(Disability::class, ['id' => 'disability_id'])
            ->via('residentDisabilities');
    }
}
