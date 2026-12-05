<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Deceased;
use common\models\Marriage;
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

    public function testDeathMarriageChronology(): void
    {
        $transaction = Deceased::getDb()->beginTransaction();
        try {
            $groom = new Resident(['resident_name' => 'Chronology groom']);
            $bride = new Resident(['resident_name' => 'Chronology bride']);
            $this->assertTrue($groom->save());
            $this->assertTrue($bride->save());
            $marriage = new Marriage([
                'groom_id' => $groom->id, 'bride_id' => $bride->id,
                'groom_name' => 'Chronology groom', 'bride_name' => 'Chronology bride',
                'marriage_date' => '2020-01-01', 'divorce_date' => '2022-01-01',
            ]);
            $this->assertTrue($marriage->save(), json_encode($marriage->getErrors()));
            $snapshot = static fn (): array => [
                Resident::findOne($groom->id)->getAttributes(),
                Resident::findOne($bride->id)->getAttributes(),
                Marriage::findOne($marriage->id)->getAttributes(),
                Deceased::find()->withDeleted()->byResident((int) $bride->id)->asArray()->all(),
            ];
            $before = $snapshot();
            foreach (['2019-01-01', '2021-01-01'] as $date) {
                $death = new Deceased(['resident_id' => $bride->id, 'death_date' => $date]);
                $this->assertFalse($death->save());
                $this->assertTrue($death->hasErrors('death_date'));
                $this->assertTrue($death->getIsNewRecord());
                $this->assertSame($before, $snapshot());
                $this->assertFalse($death->save(false));
                $this->assertSame($before, $snapshot());
            }

            // The date-only policy permits death on the divorce date.
            $death = new Deceased(['resident_id' => $bride->id, 'death_date' => '2022-01-01']);
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($bride->id)->life_status);
            $before = $snapshot();
            $death->death_date = '2021-01-01';
            $this->assertFalse($death->save());
            $this->assertTrue($death->hasErrors('death_date'));
            $this->assertSame($before, $snapshot());
            $this->assertFalse($death->save(false));
            $this->assertSame($before, $snapshot());
            $this->assertTrue($death->refresh());
            $death->death_date = '2023-01-01';
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertTrue($death->softDelete());

            // A later historical marriage blocks restore of the persisted death date.
            $later = new Marriage([
                'groom_id' => $bride->id, 'groom_name' => 'Chronology bride',
                'bride_name' => 'External spouse', 'marriage_date' => '2024-01-01',
            ]);
            $this->assertTrue($later->save(), json_encode($later->getErrors()));
            $before = $snapshot();
            $laterBefore = Marriage::findOne($later->id)->getAttributes();
            $death->death_date = '2025-01-01';
            $this->assertFalse($death->restore());
            $this->assertTrue($death->hasErrors('death_date'));
            $this->assertSame($before, $snapshot());
            $this->assertSame($laterBefore, Marriage::findOne($later->id)->getAttributes());
            $this->assertTrue($later->softDelete());
            $proposal = new Marriage([
                'groom_id' => $bride->id, 'groom_name' => 'Chronology bride',
                'bride_name' => 'External spouse', 'proposal_date' => '2024-01-01',
            ]);
            $this->assertTrue($proposal->save(), json_encode($proposal->getErrors()));
            $this->assertTrue($death->restore(), json_encode($death->getErrors()));
            $this->assertSame('2023-01-01', $death->death_date);
            $this->assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($bride->id)->life_status);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testInvalidCalendarDatesAreRejectedBeforePersistence(): void
    {
        $transaction = Deceased::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'Death calendar regression resident']);
            $this->assertTrue($resident->save());
            $snapshot = static fn (): array => [
                Resident::findOne($resident->id)->getAttributes(),
                Deceased::find()->withDeleted()->byResident((int) $resident->id)->asArray()->all(),
            ];
            $dates = ['2022-02-30', '2023-02-29', '2022-13-01', '2022-00-01', '0000-01-01'];
            $before = $snapshot();
            $level = $transaction->getLevel();
            foreach ($dates as $date) {
                foreach ([true, false] as $validate) {
                    $death = new Deceased(['resident_id' => $resident->id, 'death_date' => $date]);
                    $this->assertFalse($death->save($validate));
                    $this->assertTrue($death->hasErrors('death_date'));
                    $this->assertTrue($death->getIsNewRecord());
                    $this->assertSame($before, $snapshot());
                    $this->assertSame($level, $transaction->getLevel());
                }
            }

            $death = new Deceased(['resident_id' => $resident->id, 'death_date' => '2024-02-29']);
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertSame('2024-02-29', Deceased::findOne($death->id)->death_date);
            $this->assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($resident->id)->life_status);
            $before = $snapshot();
            foreach ($dates as $date) {
                foreach ([true, false] as $validate) {
                    $death->death_date = $date;
                    $death->notes = 'Rejected calendar correction';
                    $state = $death->captureAttributeState();
                    $old = $death->getOldAttributes();
                    $this->assertFalse($death->save($validate));
                    $this->assertTrue($death->hasErrors('death_date'));
                    $this->assertSame($state, $death->captureAttributeState());
                    $this->assertSame($old, $death->getOldAttributes());
                    $this->assertSame($before, $snapshot());
                    $this->assertSame($level, $transaction->getLevel());
                    $this->assertTrue($death->refresh());
                }
            }

            $death->death_date = '2024-03-01';
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertSame('2024-03-01', Deceased::findOne($death->id)->death_date);
            $this->assertSame((int) $before[1][0]['verlock'] + 1, (int) $death->verlock);
            $this->assertSame($level, $transaction->getLevel());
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
