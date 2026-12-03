<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\behaviors\AuditBehavior;
use common\models\User;
use Yii;

class AuditBehaviorTest extends Unit
{
    public function testActorResolutionInCommonUnitApplication(): void
    {
        $user = Yii::$app->get('user');
        $previous = $user->getIdentity();
        try {
            $user->setIdentity(null);
            $this->assertNull(AuditBehavior::currentActorId());

            $identity = new User();
            $identity->id = 123;
            $user->setIdentity($identity);
            $this->assertSame(123, AuditBehavior::currentActorId());
        } finally {
            $user->setIdentity($previous);
        }
    }
}
