<?php

namespace common\base;

use yii\db\ActiveQuery;

/**
 * Query scopes for demographic tables with the shared soft-delete columns.
 */
class BaseQuery extends ActiveQuery
{
    private ?int $deletedState = 0;

    protected function qualify(string $column): string
    {
        [, $alias] = $this->getTableNameAndAlias();

        return $alias . '.' . $column;
    }

    public function active(): static
    {
        $this->deletedState = 0;
        return $this;
    }

    public function deleted(): static
    {
        $this->deletedState = 1;
        return $this;
    }

    public function withDeleted(): static
    {
        $this->deletedState = null;
        return $this;
    }

    public function byId(int|string $id): static
    {
        return $this->andWhere([$this->qualify('id') => $id]);
    }

    public function byUuid(string $uuid): static
    {
        return $this->andWhere([$this->qualify('uuid') => $uuid]);
    }

    public function prepare($builder)
    {
        // Apply the scope to the prepared query, not the reusable ActiveQuery.
        $query = parent::prepare($builder);
        if ($this->deletedState !== null) {
            $query->andWhere([$this->qualify('is_deleted') => $this->deletedState]);
        }

        return $query;
    }
}
