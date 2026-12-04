<?php

namespace common\models\query;

use common\base\BaseQuery;

/**
 * Query scopes for the ResidentDisability model.
 */
class ResidentDisabilityQuery extends BaseQuery
{
    public function byResident(int $residentId): static
    {
        return $this->andWhere([$this->qualify('resident_id') => $residentId]);
    }

    public function byDisability(int $disabilityId): static
    {
        return $this->andWhere([$this->qualify('disability_id') => $disabilityId]);
    }
}
