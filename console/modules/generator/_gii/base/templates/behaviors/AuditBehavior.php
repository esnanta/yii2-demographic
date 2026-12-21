<?php

namespace common\behaviors;

use Yii;
use yii\base\Behavior;
use yii\db\ActiveRecord;

class AuditBehavior extends Behavior
{
    public function events(): array
    {
        return [
            ActiveRecord::EVENT_BEFORE_INSERT => 'recordCreation',
            ActiveRecord::EVENT_BEFORE_UPDATE => 'recordUpdate',
        ];
    }

    public function recordCreation(): void
    {
        $this->owner->created_at = gmdate('Y-m-d H:i:s');
        $this->owner->created_by = self::currentActorId();
    }

    public function recordUpdate(): void
    {
        if ($this->owner->getDirtyAttributes() === []) {
            return;
        }

        $this->owner->updated_at = gmdate('Y-m-d H:i:s');
        $this->owner->updated_by = self::currentActorId();
    }

    public static function currentActorId(): ?int
    {
        $app = Yii::$app;
        if ($app === null || !$app->has('user')) {
            return null;
        }

        $user = $app->get('user');
        $id = $user->getId();
        return $id === null ? null : (int) $id;
    }
}
