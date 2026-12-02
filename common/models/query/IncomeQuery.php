<?php

namespace common\models\query;

use common\base\BaseQuery;

/**
 * Query scopes for the Income model.
 */
class IncomeQuery extends BaseQuery
{
    public function byAmount(int $amount): static
    {
        return $this->overlappingRange($amount, $amount);
    }

    public function overlappingRange(int $minAmount, ?int $maxAmount): static
    {
        if ($minAmount < 0 || ($maxAmount !== null && $maxAmount < $minAmount)) {
            throw new \InvalidArgumentException('Invalid income range.');
        }

        $min = $this->qualify('min_amount');
        $max = $this->qualify('max_amount');
        $this->andWhere(['or', [$max => null], ['>=', $max, $minAmount]]);
        if ($maxAmount !== null) {
            $this->andWhere(['<=', $min, $maxAmount]);
        }

        return $this;
    }
}
