<?php

namespace common\models;

use common\models\base\Disability as BaseDisability;
use yii\db\ActiveQuery;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Disability extends BaseDisability
{
    use \common\models\traits\ProtectMasterReferences;

    protected function dependentRelations(): array
    {
        return ['residentDisabilities'];
    }

    public function getResidents(): ActiveQuery
    {
        return $this->hasMany(Resident::class, ['id' => 'resident_id'])
            ->via('residentDisabilities');
    }
}
