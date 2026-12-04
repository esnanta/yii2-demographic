<?php

namespace common\base;

use common\behaviors\AuditBehavior;
use common\behaviors\UuidBehavior;
use yii\db\ActiveRecord;

/**
 * Shared persistence contract for demographic tables.
 */
abstract class BaseActiveRecord extends ActiveRecord
{
    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'uuid' => UuidBehavior::class,
            'audit' => AuditBehavior::class,
        ]);
    }

    public static function find(): BaseQuery
    {
        return new BaseQuery(static::class);
    }

    public function safeAttributes(): array
    {
        return array_values(array_diff(parent::safeAttributes(), [
            'id', 'uuid', 'created_at', 'created_by', 'updated_at', 'updated_by',
            'is_deleted', 'deleted_at', 'deleted_by',
        ]));
    }

    /** Capture assigned attributes, including explicit nulls, without schema placeholders. */
    public function captureAttributeState(): array
    {
        if ($this->getIsNewRecord()) {
            return $this->getDirtyAttributes();
        }

        $old = $this->getOldAttributes();
        $this->setOldAttributes(null);

        try {
            return $this->getDirtyAttributes();
        } finally {
            $this->setOldAttributes($old);
        }
    }

    /** Restore a failed mutation without introducing new dirty attributes. */
    public function restoreAttributeState(array $attributes, ?array $old): void
    {
        foreach ($this->attributes() as $name) {
            if (array_key_exists($name, $attributes)) {
                $this->setAttribute($name, $attributes[$name]);
            } else {
                unset($this->$name);
            }
        }
        $this->setOldAttributes($old);
    }

    protected function softDeleteAttributes(): array
    {
        return [
            'is_deleted' => 1,
            'deleted_at' => gmdate('Y-m-d H:i:s'),
            'deleted_by' => AuditBehavior::currentActorId(),
        ];
    }

    protected function restoreAttributes(): array
    {
        return [
            'is_deleted' => 0,
            'deleted_at' => null,
            'deleted_by' => null,
        ];
    }

    public function softDelete(): bool
    {
        return $this->changeDeletedState(false);
    }

    public function restore(): bool
    {
        return $this->changeDeletedState(true);
    }

    private function changeDeletedState(bool $restore): bool
    {
        if ($this->getIsNewRecord() || (bool) $this->getOldAttribute('is_deleted') !== $restore) {
            return false;
        }

        $attributes = $restore ? $this->restoreAttributes() : $this->softDeleteAttributes();
        $attributes['updated_at'] = gmdate('Y-m-d H:i:s');
        $attributes['updated_by'] = AuditBehavior::currentActorId();

        // Conditional update avoids overwriting a concurrent delete or restore.
        $condition = array_merge($this->getOldPrimaryKey(true), ['is_deleted' => $restore ? 1 : 0]);
        if (static::updateAll($attributes, $condition) !== 1) {
            return false;
        }

        foreach ($attributes as $name => $value) {
            $this->setAttribute($name, $value);
            $this->setOldAttribute($name, $value);
        }

        return true;
    }

    public function loadSafely(array $data): bool
    {
        return $this->load($data);
    }

    public function saveSafely(): bool
    {
        return $this->save();
    }

    public function deleteSafely(): bool
    {
        return $this->delete() === 1;
    }

    /**
     * Preserve the Yii instance delete contract without physically removing a row.
     */
    public function delete()
    {
        if (!$this->beforeDelete()) {
            return false;
        }

        if (!$this->softDelete()) {
            return 0;
        }

        $this->afterDelete();
        return 1;
    }
}
