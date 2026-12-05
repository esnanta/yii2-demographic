<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\models\Deceased;
use common\models\Marriage;
use common\models\Resident;
use yii\db\ActiveRecord;

class ResidentStatusSynchronizerTest extends Unit
{
    public function testStatusTransitionsAndCorrections(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $a = $this->resident('A');
            $b = $this->resident('B');
            $c = $this->resident('C');
            $this->assertStatus($a, null, LifeStatusHelper::ALIVE);
            $marriage = new Marriage([
                'groom_id' => $a->id, 'bride_id' => $b->id,
                'groom_name' => 'A', 'bride_name' => 'B',
                'proposal_date' => '2020-01-01',
            ]);
            $this->assertTrue($marriage->save());
            $this->assertStatus($a, null, LifeStatusHelper::ALIVE);
            $this->assertStatus($b, null, LifeStatusHelper::ALIVE);
            $marriage->bride_id = $c->id;
            $marriage->bride_name = 'C';
            $this->assertTrue($marriage->save());
            $this->assertStatus($b, null, LifeStatusHelper::ALIVE);
            $this->assertStatus($c, null, LifeStatusHelper::ALIVE);

            $marriage->marriage_date = '2020-02-01';
            $this->assertTrue($marriage->save());
            $this->assertStatus($a, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
            $this->assertStatus($c, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
            $this->assertStatus($b, null, LifeStatusHelper::ALIVE);

            $death = new Deceased(['resident_id' => $c->id, 'death_date' => '2022-01-01']);
            $this->assertTrue($death->save());
            $this->assertStatus($a, MaritalStatusHelper::WIDOWED, LifeStatusHelper::ALIVE);
            $this->assertStatus($c, MaritalStatusHelper::MARRIED, LifeStatusHelper::DECEASED);
            $this->assertTrue($death->softDelete());
            $this->assertStatus($a, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
            $this->assertStatus($c, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
            $this->assertTrue($death->restore());
            $this->assertStatus($a, MaritalStatusHelper::WIDOWED, LifeStatusHelper::ALIVE);

            // An existing death cannot be reassigned, even to a resident without a death record.
            $snapshot = static fn (): array => [
                Deceased::find()->withDeleted()->byId($death->id)->asArray()->one(),
                Resident::find()->andWhere(['id' => [$a->id, $b->id, $c->id]])->orderBy('id')->asArray()->all(),
            ];
            $before = $snapshot();
            foreach ([$b->id, null, ['invalid']] as $residentId) {
                foreach ([true, false] as $validate) {
                    $death->resident_id = $residentId;
                    $death->notes = 'Forged correction';
                    $this->assertFalse($death->save($validate));
                    $this->assertTrue($death->hasErrors('resident_id'));
                    $this->assertSame($before, $snapshot());
                    $this->assertTrue($death->refresh());
                }
            }
            $death->resident_id = $b->id;
            $death->notes = 'Restricted forged correction';
            $this->assertFalse($death->save(false, ['notes']));
            $this->assertSame($before, $snapshot());
            $this->assertTrue($death->refresh());
            $death->resident_id = (string) $c->id;
            $death->notes = 'Legitimate correction';
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertSame('Legitimate correction', Deceased::findOne($death->id)->notes);
            $this->assertSame((int) $c->id, (int) Deceased::findOne($death->id)->resident_id);
            $this->assertTrue($death->softDelete());
            $replacement = new Deceased(['resident_id' => $b->id, 'death_date' => '2022-01-01']);
            $this->assertTrue($replacement->save());
            $this->assertStatus($a, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
            $this->assertStatus($c, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
            $this->assertStatus($b, null, LifeStatusHelper::DECEASED);

            $this->assertTrue($marriage->divorce('2021-01-01'));
            $this->assertStatus($a, MaritalStatusHelper::DIVORCED, LifeStatusHelper::ALIVE);
            $this->assertTrue($marriage->softDelete());
            $this->assertStatus($a, null, LifeStatusHelper::ALIVE);
            $this->assertTrue($marriage->restore());
            $this->assertStatus($a, MaritalStatusHelper::DIVORCED, LifeStatusHelper::ALIVE);

            $external = new Marriage(['groom_id' => $a->id, 'groom_name' => 'A',
                'bride_name' => 'External spouse', 'marriage_date' => '2023-01-01']);
            $this->assertTrue($external->save());
            $this->assertStatus($a, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testFailedWriteRollsBackSourceAndStatus(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $a = $this->resident('Rollback A');
            $marriage = new Marriage(['groom_id' => $a->id, 'groom_name' => 'Rollback A',
                'bride_name' => 'External spouse', 'marriage_date' => '2020-01-01']);
            $dirty = $marriage->getDirtyAttributes();
            $failure = static function () {
                throw new \RuntimeException('Injected write failure');
            };
            $marriage->on(ActiveRecord::EVENT_AFTER_INSERT, $failure);
            try {
                $marriage->save();
                $this->fail('Expected the source write to fail.');
            } catch (\RuntimeException $exception) {
                $this->assertSame('Injected write failure', $exception->getMessage());
            }
            $this->assertTrue($marriage->getIsNewRecord());
            $this->assertSame($dirty, $marriage->getDirtyAttributes());
            $this->assertFalse(Marriage::find()->withDeleted()->byResident((int) $a->id)->exists());
            $this->assertStatus($a, null, LifeStatusHelper::ALIVE);
            $marriage->off(ActiveRecord::EVENT_AFTER_INSERT, $failure);
            $this->assertTrue($marriage->save());
            $this->assertStatus($a, MaritalStatusHelper::MARRIED, LifeStatusHelper::ALIVE);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testStaleDeathUpdatePreservesOuterTransaction(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $resident = $this->resident('Nested transaction death record');
            $death = new Deceased(['resident_id' => $resident->id, 'death_date' => '2022-01-01']);
            $this->assertTrue($death->save());
            $stale = Deceased::findOne($death->id);
            $this->assertNotNull($stale);
            $death->notes = 'Concurrent annotation';
            $this->assertTrue($death->save());
            $before = Deceased::findOne($death->id)->getAttributes();
            $residentBefore = Resident::findOne($resident->id)->getAttributes();
            $stale->notes = 'Stale annotation';
            $state = $stale->captureAttributeState();
            $old = $stale->getOldAttributes();
            $level = $transaction->getLevel();
            try {
                $stale->save(false);
                $this->fail('Expected a stale death update to fail.');
            } catch (\yii\db\StaleObjectException $exception) {
                $this->assertTrue($transaction->getIsActive());
                $this->assertSame($level, $transaction->getLevel());
            }
            $this->assertSame($state, $stale->captureAttributeState());
            $this->assertSame($old, $stale->getOldAttributes());
            $this->assertSame($before, Deceased::findOne($death->id)->getAttributes());
            $this->assertSame($residentBefore, Resident::findOne($resident->id)->getAttributes());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testDerivedStatusUsesNativeVersionAndAudit(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $a = $this->resident('Version A');
            $b = $this->resident('Version B');
            $stale = Resident::findOne($a->id);
            $this->assertSame(0, (int) $stale->verlock);
            $marriage = new Marriage([
                'groom_id' => $a->id, 'bride_id' => $b->id,
                'groom_name' => 'Version A', 'bride_name' => 'Version B',
                'marriage_date' => '2020-01-01',
            ]);
            $this->assertTrue($marriage->save());
            foreach ([$a, $b] as $resident) {
                $current = Resident::findOne($resident->id);
                $this->assertSame(1, (int) $current->verlock);
                $this->assertNotNull($current->updated_at);
                $this->assertSame(\common\behaviors\AuditBehavior::currentActorId(),
                    $current->updated_by === null ? null : (int) $current->updated_by);
                $before = $current->getAttributes();
                $this->assertTrue(\common\components\ResidentStatusSynchronizer::refresh((int) $resident->id));
                $this->assertSame($before, Resident::findOne($resident->id)->getAttributes());
            }
            $stale->resident_name = 'Stale edit';
            try {
                $stale->save(false);
                $this->fail('Expected a stale resident update to fail.');
            } catch (\yii\db\StaleObjectException $e) {
                $this->assertSame('Version A', Resident::findOne($a->id)->resident_name);
            }
            $this->assertTrue($marriage->divorce('2021-01-01'));
            foreach ([$a, $b] as $resident) {
                $this->assertSame(2, (int) Resident::findOne($resident->id)->verlock);
            }
        } finally {
            $transaction->rollBack();
        }
    }

    private function resident(string $name): Resident
    {
        $resident = new Resident(['resident_name' => $name]);
        $this->assertTrue($resident->save());
        return $resident;
    }

    private function assertStatus(Resident $resident, ?int $marital, int $life): void
    {
        $row = Resident::find()->byId($resident->id)->one();
        $this->assertNotNull($row);
        $this->assertSame($marital, $row->marital_status === null ? null : (int) $row->marital_status);
        $this->assertSame($life, (int) $row->life_status);
        $this->assertSame(0, (int) $row->is_deleted);
    }
}
