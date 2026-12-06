<?php

namespace common\behaviors;

use yii\base\Behavior;
use yii\db\ActiveRecord;

class UuidBehavior extends Behavior
{
    public $attribute = 'uuid';

    public function events(): array
    {
        return [ActiveRecord::EVENT_BEFORE_INSERT => 'assignUuid'];
    }

    public function assignUuid(): void
    {
        if ($this->owner->{$this->attribute} !== null && $this->owner->{$this->attribute} !== '') {
            return;
        }

        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        $this->owner->{$this->attribute} = sprintf('%s-%s-%s-%s-%s',
            substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4),
            substr($hex, 16, 4), substr($hex, 20, 12));
    }
}
