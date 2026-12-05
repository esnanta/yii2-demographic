<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Marriage;
use common\models\Deceased;
use common\models\Resident;
use yii\db\StaleObjectException;

class MarriageTest extends Unit
{
    public function testDeathChronologyOnInsertConfirmationAndRestore(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = new Resident(['resident_name' => 'Chronology groom']);
            $bride = new Resident(['resident_name' => 'Chronology bride']);
            $this->assertTrue($groom->save());
            $this->assertTrue($bride->save());
            $pair = [
                'groom_id' => $groom->id, 'bride_id' => $bride->id,
                'groom_name' => 'Chronology groom', 'bride_name' => 'Chronology bride',
            ];
            $historical = new Marriage($pair + ['marriage_date' => '2023-01-01']);
            $this->assertTrue($historical->save());
            $this->assertTrue($historical->softDelete());
            $death = new Deceased(['resident_id' => $bride->id, 'death_date' => '2022-01-01']);
            $this->assertTrue($death->save());
            $snapshot = static fn (): array => [
                Resident::findOne($groom->id)->getAttributes(),
                Resident::findOne($bride->id)->getAttributes(),
                Deceased::find()->withDeleted()->byId($death->id)->asArray()->one(),
                Marriage::find()->withDeleted()->byResident((int) $bride->id)->orderBy('id')->asArray()->all(),
            ];
            foreach ([
                ['marriage_date' => '2023-01-01'],
                ['divorce_date' => '2023-01-01'],
            ] as $dates) {
                $before = $snapshot();
                $invalid = new Marriage($pair + $dates);
                foreach ([true, false] as $validate) {
                    $this->assertFalse($invalid->save($validate));
                    $this->assertTrue($invalid->hasErrors(array_key_first($dates)));
                    $this->assertTrue($invalid->getIsNewRecord());
                    $this->assertSame($before, $snapshot());
                }
            }

            $proposal = new Marriage($pair + ['proposal_date' => '2020-01-01']);
            $this->assertTrue($proposal->save());
            $this->assertTrue($proposal->refresh());
            $before = $snapshot();
            $proposal->marriage_date = '2023-01-01';
            foreach ([true, false] as $validate) {
                $this->assertFalse($proposal->save($validate));
                $this->assertTrue($proposal->hasErrors('marriage_date'));
                $this->assertSame($before, $snapshot());
            }
            $proposal->marriage_date = '2022-01-01';
            $this->assertTrue($proposal->save(), json_encode($proposal->getErrors()));
            $this->assertSame('2022-01-01', Marriage::findOne($proposal->id)->marriage_date);

            $before = $snapshot();
            $historical->marriage_date = '2021-01-01';
            $this->assertFalse($historical->restore());
            $this->assertTrue($historical->hasErrors('marriage_date'));
            $this->assertSame($before, $snapshot());

            $external = new Marriage([
                'groom_id' => $bride->id, 'groom_name' => 'Chronology bride',
                'bride_name' => 'External spouse', 'marriage_date' => '2023-01-01',
            ]);
            $this->assertFalse($external->save());
            $this->assertTrue($external->hasErrors('marriage_date'));
            $external->marriage_date = '2020-01-01';
            $external->divorce_date = '2022-01-01';
            $this->assertTrue($external->save(), json_encode($external->getErrors()));

            // A deleted death is not evidence of a current recorded death.
            $this->assertTrue($death->softDelete());
            $historical = Marriage::find()
                ->withDeleted()
                ->byId($historical->id)
                ->one();
            $this->assertNotNull($historical);
            $this->assertTrue((bool) $historical->is_deleted);
            $this->assertTrue($historical->restore(), json_encode($historical->getErrors()));
            $this->assertSame('2023-01-01', Marriage::findOne($historical->id)->marriage_date);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testMarriageValidationAndHistory(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = new Resident(['resident_name' => 'Test groom']);
            $bride = new Resident(['resident_name' => 'Test bride']);
            $this->assertTrue($groom->save());
            $this->assertTrue($bride->save());

            $names = ['groom_name' => 'Test groom', 'bride_name' => 'Test bride'];
            $unlinked = new Marriage($names);
            $this->assertFalse($unlinked->validate());
            $this->assertTrue($unlinked->hasErrors('groom_id'));

            $selfMarriage = new Marriage($names + ['groom_id' => $groom->id, 'bride_id' => $groom->id]);
            $this->assertFalse($selfMarriage->validate());
            $this->assertTrue($selfMarriage->hasErrors('groom_id'));

            $pair = $names + ['groom_id' => $groom->id, 'bride_id' => $bride->id];
            $invalid = new Marriage($pair + ['marriage_date' => '2024-02-30']);
            $this->assertFalse($invalid->validate());
            $this->assertTrue($invalid->hasErrors('marriage_date'));

            $invalid = new Marriage($pair + ['proposal_date' => '2024-04-01', 'marriage_date' => '2024-03-01']);
            $this->assertFalse($invalid->validate());
            $this->assertTrue($invalid->hasErrors('marriage_date'));

            $invalid = new Marriage($pair + ['marriage_date' => '2024-03-01', 'divorce_date' => '2024-02-01']);
            $this->assertFalse($invalid->validate());
            $this->assertTrue($invalid->hasErrors('divorce_date'));

            $future = new Marriage($pair + ['marriage_date' => date('Y-m-d', strtotime('+1 day'))]);
            $this->assertFalse($future->validate());
            $this->assertTrue($future->hasErrors('marriage_date'));

            $proposal = new Marriage($names + ['groom_id' => $groom->id, 'proposal_date' => '2024-01-01']);
            $this->assertTrue($proposal->save());
            $this->assertFalse(Marriage::find()->byId($proposal->id)->confirmed()->exists());

            $history = new Marriage($pair + ['marriage_date' => '2024-03-01', 'divorce_date' => '2024-06-01']);
            $this->assertTrue($history->save());
            $remarriage = new Marriage($pair + ['marriage_date' => '2025-01-01']);
            $this->assertTrue($remarriage->save());
            $this->assertSame(2, (int) Marriage::find()->byResident((int) $groom->id)->confirmed('2025-02-01')->count());
            $this->assertSame(1, (int) Marriage::find()->byBride((int) $bride->id)->divorced('2025-02-01')->count());
            $this->assertFalse(Marriage::find()->byId($remarriage->id)->confirmed('2024-12-31')->exists());
            $before = Resident::findOne($groom->id)->getAttributes();
            $this->assertGreaterThan((int) $groom->verlock, (int) $before['verlock']);
            $groom->resident_name = 'Renamed groom';
            try {
                $groom->save();
                $this->fail('Expected the stale resident update to be rejected.');
            } catch (StaleObjectException $exception) {
                $this->assertSame($before, Resident::findOne($groom->id)->getAttributes());
            }

            // Start a new edit from the current persisted resident state.
            $this->assertTrue($groom->refresh());
            $groom->resident_name = 'Renamed groom';
            $this->assertTrue($groom->save());
            $this->assertSame('Test groom', Marriage::find()->byId($history->id)->one()->groom_name);

            $this->assertTrue($history->softDelete());
            $this->assertFalse(Marriage::find()->byId($history->id)->exists());
            $this->assertTrue(Marriage::find()->withDeleted()->byId($history->id)->exists());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testRestorePreservesPersistedMarriageHistory(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = new Resident(['resident_name' => 'Marriage restore groom']);
            $bride = new Resident(['resident_name' => 'Marriage restore bride']);
            $alternate = new Resident(['resident_name' => 'Marriage restore alternate']);
            foreach ([$groom, $bride, $alternate] as $resident) {
                $this->assertTrue($resident->save());
            }
            $marriage = new Marriage([
                'groom_id' => $groom->id, 'bride_id' => $bride->id,
                'groom_name' => 'Original groom', 'bride_name' => 'Original bride',
                'marriage_date' => '2020-01-01', 'notes' => 'Original marriage history',
            ]);
            $this->assertTrue($marriage->save(), json_encode($marriage->getErrors()));
            $this->assertTrue($marriage->refresh());
            $this->assertTrue($marriage->softDelete());
            $this->assertTrue($bride->refresh());
            $this->assertTrue($bride->softDelete());
            $snapshot = static fn (): array => [
                Marriage::find()->withDeleted()->byId($marriage->id)->asArray()->one(),
                Resident::find()->withDeleted()->andWhere(['id' => [$groom->id, $bride->id, $alternate->id]])
                    ->orderBy('id')->asArray()->all(),
            ];
            $marriage->bride_id = $alternate->id;
            $marriage->bride_name = 'Unsaved bride';
            $marriage->marriage_date = '2021-01-01';
            $marriage->notes = 'Unsaved history';
            $before = $snapshot();
            $state = $marriage->captureAttributeState();
            $old = $marriage->getOldAttributes();
            $this->assertFalse($marriage->restore());
            $this->assertTrue($marriage->hasErrors('bride_id'));
            $this->assertSame($before, $snapshot());
            $this->assertSame($state, $marriage->captureAttributeState());
            $this->assertSame($old, $marriage->getOldAttributes());
            $this->assertTrue($bride->restore());

            $stale = Marriage::find()->deleted()->byId($marriage->id)->one();
            $this->assertNotNull($stale);
            $previous = $stale->getAttributes();
            $alternateBefore = Resident::findOne($alternate->id)->getAttributes();
            $this->assertTrue($marriage->restore(), json_encode($marriage->getErrors()));
            $this->assertFalse($marriage->hasErrors());
            foreach (['id', 'uuid', 'groom_id', 'bride_id', 'groom_name', 'bride_name',
                'marriage_date', 'divorce_date', 'notes', 'created_at', 'created_by'] as $field) {
                $this->assertSame($previous[$field], $marriage->$field);
            }
            $this->assertSame((int) $previous['verlock'] + 1, (int) $marriage->verlock);
            $this->assertSame(0, (int) $marriage->is_deleted);
            $this->assertNull($marriage->deleted_at);
            $this->assertNull($marriage->deleted_by);
            $this->assertSame([], $marriage->getDirtyAttributes());
            $this->assertSame($marriage->getAttributes(), Marriage::findOne($marriage->id)->getAttributes());
            foreach ([$groom, $bride] as $resident) {
                $this->assertSame(\common\helpers\MaritalStatusHelper::MARRIED,
                    (int) Resident::findOne($resident->id)->marital_status);
            }
            $this->assertSame($alternateBefore, Resident::findOne($alternate->id)->getAttributes());
            $this->assertTrue($marriage->softDelete());
            $before = $snapshot();
            $this->assertFalse($stale->restore());
            $this->assertSame($before, $snapshot());
            $this->assertTrue($marriage->restore());
        } finally {
            $transaction->rollBack();
        }
    }
}
