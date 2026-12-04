<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Deceased;
use common\helpers\LifeStatusHelper;
use common\models\Resident;

class DeceasedTest extends Unit
{
    public function testDeathValidationAndRestore(): void
    {
        $transaction = Deceased::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'Test resident', 'birth_date' => '1950-01-01']);
            $this->assertTrue($resident->save());
            $attributes = ['resident_id' => $resident->id];
            foreach ([
                ['death_date' => '1949-12-31'],
                ['death_date' => '2025-02-30'],
                ['death_date' => date('Y-m-d', strtotime('+1 day'))],
                ['death_date' => '2025-05-01', 'burial_date' => '2025-04-30'],
            ] as $invalid) {
                $model = new Deceased($attributes + $invalid);
                $this->assertFalse($model->validate());
            }

            $record = new Deceased($attributes + [
                'death_date' => '2025-05-01',
                'burial_date' => '2025-05-02',
                'notes' => 'Original notes',
            ]);
            $this->assertTrue($record->save());
            $this->assertSame(LifeStatusHelper::DECEASED, (int) Resident::find()->byId($resident->id)->one()->life_status);
            $this->assertFalse($resident->softDelete());
            $this->assertTrue(Deceased::find()->byId($record->id)->byDeathPeriod('2025-05-01', '2025-05-01')->exists());
            $this->assertFalse(Deceased::find()->byId($record->id)->byDeathPeriod('2025-05-02', '2025-05-31')->exists());

            $duplicate = new Deceased($attributes + ['death_date' => '2025-05-03']);
            $this->assertFalse($duplicate->validate());
            $this->assertTrue($record->softDelete());
            $this->assertSame(LifeStatusHelper::ALIVE, (int) Resident::find()->byId($resident->id)->one()->life_status);
            $this->assertFalse(Deceased::find()->byId($record->id)->exists());
            $this->assertFalse($duplicate->validate());
            $this->assertTrue(Resident::find()->byId($resident->id)->exists());

            $deleted = $duplicate->findDeletedRecord();
            $this->assertNotNull($deleted);
            // Life status returned to its initial value, but the version advanced twice.
            $before = Resident::findOne($resident->id)->getAttributes();
            $this->assertSame((int) $resident->verlock + 2, (int) $before['verlock']);
            $this->assertFalse($resident->softDelete());
            $this->assertSame($before, Resident::findOne($resident->id)->getAttributes());
            $this->assertTrue($resident->refresh());
            $this->assertTrue($resident->softDelete());
            $this->assertFalse($deleted->restore());
            $this->assertTrue($resident->restore());
            $deleted->notes = 'Unsaved correction';
            $this->assertTrue($deleted->restore());
            $this->assertSame('Original notes', $deleted->notes);
            $this->assertSame(LifeStatusHelper::DECEASED, (int) Resident::find()->byId($resident->id)->one()->life_status);
            $restored = Deceased::find()->byResident((int) $resident->id)->one();
            $this->assertSame((string) $record->id, (string) $restored->id);
            $this->assertSame($record->uuid, $restored->uuid);
            $this->assertSame('2025-05-01', $restored->death_date);
            $this->assertSame('Original notes', $restored->notes);
            $other = new Resident(['resident_name' => 'Second death test resident']);
            $this->assertTrue($other->save());
            $otherDeath = new Deceased(['resident_id' => $other->id, 'death_date' => '2025-05-03']);
            $this->assertTrue($otherDeath->save());
            $restored->resident_id = $other->id;
            $this->assertFalse($restored->save());
            $this->assertTrue($otherDeath->softDelete());
            $this->assertFalse($restored->save());
            $this->assertSame((int) $resident->id, (int) Deceased::find()->byId($record->id)->one()->resident_id);
            $this->assertSame(1, (int) Deceased::find()->withDeleted()->byResident((int) $resident->id)->count());
            $this->assertTrue(Resident::find()->byId($resident->id)->exists());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testInvalidDeathPeriod(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Deceased::find()->byDeathPeriod('2025-05-02', '2025-05-01');
    }
}
