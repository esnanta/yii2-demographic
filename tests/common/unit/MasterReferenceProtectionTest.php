<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Religion;
use common\models\Resident;

class MasterReferenceProtectionTest extends Unit
{
    public function testReferencedMasterCannotBeDeleted(): void
    {
        $transaction = Religion::getDb()->beginTransaction();
        try {
            $religion = new Religion(['title' => 'Reference protection test']);
            $this->assertTrue($religion->save());
            $resident = new Resident(['resident_name' => 'Reference test', 'religion_id' => $religion->id]);
            $this->assertTrue($resident->save());
            $this->assertFalse($religion->softDelete());
            $this->assertTrue($religion->hasErrors('title'));
            $this->assertTrue(Religion::find()->byId($religion->id)->exists());
            $this->assertTrue($resident->softDelete());
            $this->assertTrue($religion->softDelete());
            $this->assertFalse(Religion::find()->byId($religion->id)->exists());
        } finally {
            $transaction->rollBack();
        }
    }
}
