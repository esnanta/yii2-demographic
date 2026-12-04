<?php

namespace common\models\query;

use common\base\BaseQuery;

/**
 * Query scopes for the Marriage model.
 */
class MarriageQuery extends BaseQuery
{
    public function byGroom(int $residentId): static
    {
        return $this->andWhere([$this->qualify('groom_id') => $residentId]);
    }

    public function byBride(int $residentId): static
    {
        return $this->andWhere([$this->qualify('bride_id') => $residentId]);
    }

    public function byResident(int $residentId): static
    {
        return $this->andWhere(['or',
            [$this->qualify('groom_id') => $residentId],
            [$this->qualify('bride_id') => $residentId],
        ]);
    }

    /** Recorded legal marriage date, not an assertion that the marriage is still active. */
    public function confirmed(?string $date = null): static
    {
        return $this->andWhere(['<=', $this->qualify('marriage_date'), $date ?? date('Y-m-d')]);
    }

    public function divorced(?string $date = null): static
    {
        return $this->andWhere(['<=', $this->qualify('divorce_date'), $date ?? date('Y-m-d')]);
    }
}
