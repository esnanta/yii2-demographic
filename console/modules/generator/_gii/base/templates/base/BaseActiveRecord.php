<?php

namespace common\base;

use common\behaviors\AuditBehavior;
use common\behaviors\UuidBehavior;
use yii\db\ActiveRecord;
use yii\db\StaleObjectException;

/** Persistence contract for the versioned project tables. */
abstract class BaseActiveRecord extends ActiveRecord
{
    public const INTERNAL_ATTRIBUTES = [
        'id', 'uuid', 'verlock', 'is_deleted', 'created_at', 'created_by',
        'updated_at', 'updated_by', 'deleted_at', 'deleted_by',
    ];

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

    public function optimisticLock(): string
    {
        return 'verlock';
    }

    /** Parse a signed BIGINT version without a float conversion or silent overflow. */
    public static function isValidLockVersion(mixed $version): bool
    {
        if (is_int($version)) {
            return $version >= 0;
        }
        if (!is_string($version) || !preg_match('/^(0|[1-9][0-9]*)$/D', $version)) {
            return false;
        }
        $max = (string) PHP_INT_MAX;
        return strlen($version) < strlen($max)
            || (strlen($version) === strlen($max) && strcmp($version, $max) <= 0);
    }

    public function matchesLockVersion(mixed $persistedVersion): bool
    {
        return !$this->getIsNewRecord()
            && self::isValidLockVersion($this->verlock)
            && self::isValidLockVersion($persistedVersion)
            && (int) $this->verlock === (int) $persistedVersion;
    }

    public function safeAttributes(): array
    {
        return array_values(array_diff(parent::safeAttributes(), self::INTERNAL_ATTRIBUTES));
    }

    protected function insertInternal($attributes = null)
    {
        $this->verlock = 0;
        $this->is_deleted = 0;
        if ($attributes !== null) {
            $attributes = array_unique([...$attributes, ...static::primaryKey(), 'verlock', 'is_deleted',
                'uuid', 'created_at', 'created_by']);
        }
        return parent::insertInternal($attributes);
    }

    protected function updateInternal($attributes = null)
    {
        if ($attributes !== null && $this->getDirtyAttributes($attributes) !== []) {
            $attributes = array_unique([...$attributes, 'updated_at', 'updated_by']);
        }
        $audit = $this->getAttributes(['updated_at', 'updated_by']);
        try {
            return parent::updateInternal($attributes);
        } catch (StaleObjectException $exception) {
            $this->setAttributes($audit, false);
            throw $exception;
        }
    }

    public function beforeSave($insert)
    {
        if (!$insert && (!self::isValidLockVersion($this->verlock) || (int) $this->verlock === PHP_INT_MAX)) {
            throw new StaleObjectException('The record has no incrementable version.');
        }
        return parent::beforeSave($insert);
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
        if ($this->getIsNewRecord() || (bool) $this->getOldAttribute('is_deleted') !== $restore
            || !self::isValidLockVersion($this->verlock) || (int) $this->verlock === PHP_INT_MAX) {
            return false;
        }

        $now = gmdate('Y-m-d H:i:s');
        $actor = AuditBehavior::currentActorId();
        $attributes = [
            'is_deleted' => $restore ? 0 : 1,
            'deleted_at' => $restore ? null : $now,
            'deleted_by' => $restore ? null : $actor,
            'updated_at' => $now,
            'updated_by' => $actor,
            'verlock' => (int) $this->verlock + 1,
        ];
        $condition = $this->getOldPrimaryKey(true) + [
            'is_deleted' => $restore ? 1 : 0,
            'verlock' => $this->verlock,
        ];
        if (static::updateAll($attributes, $condition) !== 1) {
            return false;
        }

        foreach ($attributes as $name => $value) {
            $this->setAttribute($name, $value);
            $this->setOldAttribute($name, $value);
        }
        return true;
    }

    /** Expose soft deletion through Yii's instance delete contract. */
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
