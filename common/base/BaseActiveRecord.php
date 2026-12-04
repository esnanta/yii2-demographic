<?php

namespace common\base;

use common\behaviors\AuditBehavior;
use common\behaviors\UuidBehavior;
use yii\behaviors\OptimisticLockBehavior;
use yii\db\ActiveRecord;
use yii\db\StaleObjectException;
use yii\validators\NumberValidator;

/**
 * Shared persistence contract for demographic tables.
 */
abstract class BaseActiveRecord extends ActiveRecord
{
    private const MAX_LOCK_VERSION = 2147483647;

    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'uuid' => UuidBehavior::class,
            'audit' => AuditBehavior::class,
            'optimisticLock' => [
                'class' => OptimisticLockBehavior::class,
                // Internal writes must use the model version, not unrelated request data.
                'value' => fn () => $this->verlock,
            ],
        ]);
    }

    public function optimisticLock(): string
    {
        return 'verlock';
    }

    protected function insertInternal($attributes = null)
    {
        // Initialize the instance as well as the database, including restricted inserts.
        $this->verlock = 0;
        if ($attributes !== null) {
            $attributes = array_values(array_unique(array_merge($attributes, ['verlock'])));
        }
        return parent::insertInternal($attributes);
    }

    /** Validate the version stored in the signed integer lock column. */
    public static function isValidLockVersion(mixed $version): bool
    {
        return (is_int($version) || is_string($version))
            && (new NumberValidator(['integerOnly' => true, 'min' => 0, 'max' => self::MAX_LOCK_VERSION]))->validate($version);
    }

    /** Compare the instance's expected version before any locked-state rebase. */
    public function matchesLockVersion(mixed $persistedVersion): bool
    {
        $expected = $this->getAttribute($this->optimisticLock());
        return !$this->getIsNewRecord()
            && self::isValidLockVersion($expected)
            && self::isValidLockVersion($persistedVersion)
            && (int) $expected === (int) $persistedVersion;
    }

    public function beforeSave($insert)
    {
        if (!$insert && !self::isValidLockVersion($this->verlock)) {
            throw new StaleObjectException('The object has no valid lock version.');
        }
        return parent::beforeSave($insert);
    }

    public static function find(): BaseQuery
    {
        return new BaseQuery(static::class);
    }

    public function safeAttributes(): array
    {
        return array_values(array_diff(parent::safeAttributes(), [
            'id', 'uuid', 'created_at', 'created_by', 'updated_at', 'updated_by',
            'is_deleted', 'deleted_at', 'deleted_by', 'verlock',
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

        // Soft deletion bypasses native instance update; keep its state and version predicates atomic.
        $version = $this->verlock;
        if (!self::isValidLockVersion($version) || (int) $version >= self::MAX_LOCK_VERSION) {
            return false;
        }
        $attributes['verlock'] = (int) $version + 1;
        $condition = array_merge($this->getOldPrimaryKey(true), [
            'is_deleted' => $restore ? 1 : 0,
            'verlock' => $version,
        ]);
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
