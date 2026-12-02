<?php

namespace common\models\query;

use common\base\BaseQuery;

/**
 * Query scopes for the FamilyMember model.
 */
class FamilyMemberQuery extends BaseQuery
{
    public function byResident(int $residentId): static
    {
        return $this->andWhere([$this->qualify('resident_id') => $residentId]);
    }

    public function byFamily(int $familyId): static
    {
        return $this->andWhere([$this->qualify('family_id') => $familyId]);
    }

    /** Membership periods are half-open; unknown boundaries are unbounded. */
    public function overlappingPeriod(?string $startDate, ?string $endDate): static
    {
        $start = $this->qualify('start_date');
        $end = $this->qualify('end_date');
        if ($startDate !== null) {
            $this->andWhere(['or', [$end => null], ['>', $end, $startDate]]);
        }
        if ($endDate !== null) {
            $this->andWhere(['or', [$start => null], ['<', $start, $endDate]]);
        }

        return $this;
    }

    public function current(?string $date = null): static
    {
        $date ??= date('Y-m-d');
        $start = $this->qualify('start_date');
        $end = $this->qualify('end_date');

        return $this->andWhere(['or', [$start => null], ['<=', $start, $date]])
            ->andWhere(['or', [$end => null], ['>', $end, $date]]);
    }
}
