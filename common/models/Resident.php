<?php

namespace common\models;

use common\models\base\Resident as BaseResident;
use yii\db\ActiveQuery;

/**
 * Domain model. Custom rules and behavior belong here.
 */
class Resident extends BaseResident
{
    public function getHeadedFamilies(): ActiveQuery
    {
        return $this->hasMany(Family::class, ['head_id' => 'id']);
    }

    public function getCurrentFamilyMembers(): \common\models\query\FamilyMemberQuery
    {
        return $this->hasMany(FamilyMember::class, ['resident_id' => 'id'])->current();
    }

    public function getMemberFamilies(): ActiveQuery
    {
        return $this->hasMany(Family::class, ['id' => 'family_id'])
            ->via('currentFamilyMembers');
    }

    public function getDisabilities(): ActiveQuery
    {
        return $this->hasMany(Disability::class, ['id' => 'disability_id'])
            ->via('residentDisabilities');
    }
}
