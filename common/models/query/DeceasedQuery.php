<?php

namespace common\models\query;

use common\base\BaseQuery;

/**
 * Query scopes for the Deceased model.
 */
class DeceasedQuery extends BaseQuery
{
    public function byResident(int $residentId): static
    {
        return $this->andWhere([$this->qualify('resident_id') => $residentId]);
    }

    /** Inclusive calendar-date range. */
    public function byDeathPeriod(string $startDate, string $endDate): static
    {
        foreach ([$startDate, $endDate] as $date) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                throw new \InvalidArgumentException('Invalid death period date.');
            }
        }
        if ($startDate > $endDate) {
            throw new \InvalidArgumentException('Invalid death period order.');
        }

        return $this->andWhere(['between', $this->qualify('death_date'), $startDate, $endDate]);
    }
}
