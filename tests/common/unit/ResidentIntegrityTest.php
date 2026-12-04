<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Deceased;
use common\models\Resident;

class ResidentIntegrityTest extends Unit
{
    public function testDeathHistoryProtectsResidentAndBirthDate(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'Integrity test', 'birth_date' => '1950-01-01']);
            $this->assertTrue($resident->save());
            $death = new Deceased(['resident_id' => $resident->id, 'death_date' => '2020-01-01']);
            $this->assertTrue($death->save());
            $this->assertFalse($resident->softDelete());
            $this->assertTrue($resident->hasErrors('resident_name'));
            $resident->birth_date = '2021-01-01';
            $this->assertFalse($resident->save());
            $this->assertTrue($resident->hasErrors('birth_date'));
            $this->assertSame('1950-01-01', Resident::find()->byId($resident->id)->one()->birth_date);
            $resident->birth_date = '1949-01-01';
            $this->assertTrue($resident->save());
            $this->assertTrue($death->softDelete());
            $this->assertTrue($resident->softDelete());
        } finally {
            $transaction->rollBack();
        }
    }
}
