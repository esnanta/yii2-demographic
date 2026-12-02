<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Deceased;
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
            $this->assertTrue(Deceased::find()->byId($record->id)->byDeathPeriod('2025-05-01', '2025-05-01')->exists());
            $this->assertFalse(Deceased::find()->byId($record->id)->byDeathPeriod('2025-05-02', '2025-05-31')->exists());

            $duplicate = new Deceased($attributes + ['death_date' => '2025-05-03']);
            $this->assertFalse($duplicate->validate());
            $this->assertTrue($record->softDelete());
            $this->assertFalse(Deceased::find()->byId($record->id)->exists());
            $this->assertFalse($duplicate->validate());
            $this->assertTrue(Resident::find()->byId($resident->id)->exists());

            $deleted = $duplicate->findDeletedRecord();
            $this->assertNotNull($deleted);
            $this->assertTrue($resident->softDelete());
            $this->assertFalse($deleted->restore());
            $this->assertTrue($resident->restore());
            $deleted = $duplicate->findDeletedRecord();
            $this->assertTrue($deleted->restore());
            $restored = Deceased::find()->byResident((int) $resident->id)->one();
            $this->assertSame((string) $record->id, (string) $restored->id);
            $this->assertSame($record->uuid, $restored->uuid);
            $this->assertSame('2025-05-01', $restored->death_date);
            $this->assertSame('Original notes', $restored->notes);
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
