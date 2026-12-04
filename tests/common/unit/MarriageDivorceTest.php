<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\MaritalStatusHelper;
use common\models\Deceased;
use common\models\Marriage;
use common\models\Resident;
use RuntimeException;
use yii\db\ActiveRecord;

class MarriageDivorceTest extends Unit
{
    public function testDivorcePreservesHistoryAndSynchronizesBothParties(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = $this->resident('Divorce groom');
            $bride = $this->resident('Divorce bride');
            $marriage = $this->marriage($groom, $bride, [
                'proposal_date' => '2020-01-01',
                'engagement_date' => '2020-02-01',
                'reception_date' => '2020-04-01',
                'notes' => 'Historical notes',
            ]);
            $stale = Marriage::findOne($marriage->id);
            $before = $marriage->getAttributes();
            $this->assertTrue($marriage->canDivorce());
            $this->assertStatus($groom, MaritalStatusHelper::MARRIED);
            $this->assertStatus($bride, MaritalStatusHelper::MARRIED);

            $this->assertTrue($marriage->divorce('2021-01-01'), json_encode($marriage->getErrors()));
            $this->assertFalse($marriage->canDivorce());
            $this->assertSame('2021-01-01', $marriage->divorce_date);
            $this->assertSame('2021-01-01', $marriage->getOldAttribute('divorce_date'));
            $this->assertSame([], $marriage->getDirtyAttributes());
            $after = Marriage::findOne($marriage->id)->getAttributes();
            $this->assertSame((int) $before['verlock'] + 1, (int) $after['verlock']);
            foreach (['divorce_date', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
                unset($before[$attribute], $after[$attribute]);
            }
            $this->assertSame($before, $after);
            $this->assertStatus($groom, MaritalStatusHelper::DIVORCED);
            $this->assertStatus($bride, MaritalStatusHelper::DIVORCED);
            $this->assertRejected($marriage, '2021-02-01');
            $this->assertRejected($stale, '2021-02-01');
            $this->assertSame('2021-01-01', Marriage::findOne($marriage->id)->divorce_date);

            $remarriage = $this->marriage($groom, $bride, ['marriage_date' => '2022-01-01']);
            $this->assertStatus($groom, MaritalStatusHelper::MARRIED);
            $this->assertStatus($bride, MaritalStatusHelper::MARRIED);
            $this->assertSame(2, (int) Marriage::find()->byResident((int) $groom->id)->confirmed()->count());

            // Existing policy permits overlapping marriages; an active one takes precedence.
            $external = $this->marriage($groom, null, ['marriage_date' => '2023-01-01']);
            $this->assertTrue($external->divorce('2024-01-01'), json_encode($external->getErrors()));
            $this->assertStatus($groom, MaritalStatusHelper::MARRIED);
            $this->assertTrue($remarriage->divorce('2024-02-01'), json_encode($remarriage->getErrors()));
            $this->assertStatus($groom, MaritalStatusHelper::DIVORCED);
            $this->assertStatus($bride, MaritalStatusHelper::DIVORCED);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testRejectInvalidAndStaleOperations(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = $this->resident('Invalid divorce groom');
            $bride = $this->resident('Invalid divorce bride');
            $new = new Marriage(['groom_id' => $groom->id, 'groom_name' => 'New', 'bride_name' => 'External']);
            $this->assertFalse($new->canDivorce());
            $this->assertRejected($new, '2021-01-01');

            $proposal = $this->marriage($groom, null, ['marriage_date' => null, 'proposal_date' => '2020-01-01']);
            $this->assertFalse($proposal->canDivorce());
            $this->assertRejected($proposal, '2021-01-01');
            $engagement = $this->marriage($groom, null, ['marriage_date' => null, 'engagement_date' => '2020-02-01']);
            $this->assertRejected($engagement, '2021-01-01');
            $this->assertStatus($groom, null);

            $marriage = $this->marriage($groom, $bride, ['reception_date' => '2020-04-01']);
            $before = $marriage->getAttributes();
            foreach (['', '2021-02-30', '2021-1-01', '2019-01-01', '2020-03-15', date('Y-m-d', strtotime('+1 day'))] as $date) {
                $this->assertRejected($marriage, $date);
                $this->assertSame($before, Marriage::findOne($marriage->id)->getAttributes());
            }
            $this->assertStatus($groom, MaritalStatusHelper::MARRIED);
            $this->assertStatus($bride, MaritalStatusHelper::MARRIED);

            $stale = Marriage::findOne($marriage->id);
            $marriage->notes = 'Concurrent correction';
            $this->assertTrue($marriage->save());
            $this->assertRejected($stale, '2021-01-01');
            $marriage->notes = 'Unsaved unrelated change';
            $this->assertRejected($marriage, '2021-01-01');
            $this->assertSame('Unsaved unrelated change', $marriage->notes);
            $this->assertSame('Concurrent correction', Marriage::findOne($marriage->id)->notes);
            $this->assertTrue($marriage->refresh());

            $stale = Marriage::findOne($marriage->id);
            $this->assertTrue($marriage->softDelete());
            $this->assertFalse($marriage->canDivorce());
            $this->assertRejected($marriage, '2021-01-01');
            $this->assertRejected($stale, '2021-01-01');
            $this->assertNull(Marriage::find()->withDeleted()->byId($marriage->id)->one()->divorce_date);
            $this->assertStatus($groom, null);

            // Existing historical import of a divorce with unknown marriage date remains valid.
            $history = $this->marriage($groom, null, ['marriage_date' => null, 'divorce_date' => '2021-01-01']);
            $this->assertFalse($history->canDivorce());
            $this->assertSame('2021-01-01', $history->divorce_date);
            $this->assertStatus($groom, MaritalStatusHelper::DIVORCED);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testLockedVersionRejectsBusinessStateABA(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = $this->resident('Version groom');
            $bride = $this->resident('Version bride');
            $marriage = $this->marriage($groom, $bride, ['notes' => 'Original']);
            $stale = Marriage::findOne($marriage->id);
            $marriage->notes = 'Changed';
            $this->assertTrue($marriage->save());
            $marriage->notes = 'Original';
            $this->assertTrue($marriage->save());
            $this->assertSame((int) $stale->verlock + 2, (int) $marriage->verlock);
            $snapshot = static fn (): array => [
                Marriage::findOne($marriage->id)->getAttributes(),
                Resident::findOne($groom->id)->getAttributes(),
                Resident::findOne($bride->id)->getAttributes(),
            ];
            $before = $snapshot();
            $this->assertRejected($stale, '2021-01-01');
            $this->assertFalse($stale->save(false));
            $this->assertTrue($stale->hasErrors('marriage_date'));
            $this->assertSame($before, $snapshot());
            $stale->notes = 'Stale correction';
            $state = $stale->captureAttributeState();
            $old = $stale->getOldAttributes();
            $this->assertFalse($stale->save(false));
            $this->assertSame($state, $stale->captureAttributeState());
            $this->assertSame($old, $stale->getOldAttributes());
            $this->assertSame($before, $snapshot());
            $this->assertTrue($stale->refresh());
            $stale->verlock = null;
            $this->assertFalse($stale->save(false));
            $this->assertSame($before, $snapshot());
            $this->assertTrue($stale->refresh());
            $this->assertTrue($stale->divorce('2021-01-01'));
            $this->assertSame((int) $before[0]['verlock'] + 1, (int) $stale->verlock);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testDeathChronologyAndAtomicRollback(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = $this->resident('Death chronology groom');
            $bride = $this->resident('Death chronology bride');
            $marriage = $this->marriage($groom, $bride);
            $death = new Deceased(['resident_id' => $bride->id, 'death_date' => '2022-01-01']);
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertStatus($groom, MaritalStatusHelper::WIDOWED);
            $this->assertRejected($marriage, '2023-01-01');
            $this->assertNull(Marriage::findOne($marriage->id)->divorce_date);

            // A backdated divorce before a recorded death is a valid historical event.
            $before = $marriage->getAttributes();
            $old = $marriage->getOldAttributes();
            $dirty = $marriage->getDirtyAttributes();
            $groomBefore = Resident::findOne($groom->id)->getAttributes();
            $brideBefore = Resident::findOne($bride->id)->getAttributes();
            $failure = static function (): void {
                throw new RuntimeException('Injected divorce write failure');
            };
            $marriage->on(ActiveRecord::EVENT_AFTER_UPDATE, $failure);
            try {
                $marriage->divorce('2021-01-01');
                $this->fail('Expected the divorce write to fail.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Injected divorce write failure', $exception->getMessage());
            } finally {
                $marriage->off(ActiveRecord::EVENT_AFTER_UPDATE, $failure);
            }
            $this->assertSame($before, $marriage->getAttributes());
            $this->assertSame($old, $marriage->getOldAttributes());
            $this->assertSame($dirty, $marriage->getDirtyAttributes());
            $this->assertSame($before, Marriage::findOne($marriage->id)->getAttributes());
            $this->assertSame($groomBefore, Resident::findOne($groom->id)->getAttributes());
            $this->assertSame($brideBefore, Resident::findOne($bride->id)->getAttributes());
            $this->assertTrue($marriage->divorce('2021-01-01'), json_encode($marriage->getErrors()));
            $this->assertStatus($groom, MaritalStatusHelper::DIVORCED);
            $this->assertStatus($bride, MaritalStatusHelper::DIVORCED);

            $external = $this->marriage($groom, null, ['marriage_date' => '2023-01-01']);
            $this->assertTrue($external->divorce('2024-01-01'), json_encode($external->getErrors()));
            $this->assertStatus($groom, MaritalStatusHelper::DIVORCED);

            // The death check also applies when the groom is the deceased linked party.
            $other = $this->resident('Deceased groom');
            $external = $this->marriage($other, null);
            $death = new Deceased(['resident_id' => $other->id, 'death_date' => '2022-01-01']);
            $this->assertTrue($death->save());
            $this->assertRejected($external, '2023-01-01');
            $this->assertNull(Marriage::findOne($external->id)->divorce_date);
        } finally {
            $transaction->rollBack();
        }
    }

    private function resident(string $name): Resident
    {
        $resident = new Resident(['resident_name' => $name]);
        $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
        return $resident;
    }

    private function marriage(Resident $groom, ?Resident $bride, array $attributes = []): Marriage
    {
        $marriage = new Marriage($attributes + [
            'groom_id' => $groom->id,
            'bride_id' => $bride?->id,
            'groom_name' => $groom->resident_name,
            'bride_name' => $bride?->resident_name ?? 'External spouse',
            'marriage_date' => '2020-03-01',
        ]);
        $this->assertTrue($marriage->save(), json_encode($marriage->getErrors()));
        $this->assertTrue($marriage->refresh());
        return $marriage;
    }

    private function assertRejected(Marriage $marriage, string $date): void
    {
        $before = $marriage->getAttributes();
        $old = $marriage->getOldAttributes();
        $this->assertFalse($marriage->divorce($date));
        $this->assertTrue($marriage->hasErrors('divorce_date'));
        $this->assertSame($before, $marriage->getAttributes());
        $this->assertSame($old, $marriage->getOldAttributes());
    }

    private function assertStatus(Resident $resident, ?int $expected): void
    {
        $row = Resident::findOne($resident->id);
        $this->assertNotNull($row);
        $this->assertSame($expected, $row->marital_status === null ? null : (int) $row->marital_status);
    }
}
