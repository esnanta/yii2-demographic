<?php

namespace common\models\query;

use common\base\BaseQuery;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;

/**
 * Query scopes for the Resident model.
 */
class ResidentQuery extends BaseQuery
{
    public function alive(): static
    {
        return $this->andWhere([$this->qualify('life_status') => LifeStatusHelper::ALIVE]);
    }

    public function deceased(): static
    {
        return $this->andWhere([$this->qualify('life_status') => LifeStatusHelper::DECEASED]);
    }

    public function byMaritalStatus(?int $status): static
    {
        if ($status !== null && !array_key_exists($status, MaritalStatusHelper::getList())) {
            throw new \InvalidArgumentException('Invalid marital status.');
        }

        return $this->andWhere([$this->qualify('marital_status') => $status]);
    }
}
