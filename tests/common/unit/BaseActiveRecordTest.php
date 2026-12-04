<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Family;
use common\models\Resident;
use common\models\Religion;
use RuntimeException;
use yii\db\ActiveRecord;
use yii\db\StaleObjectException;

class BaseActiveRecordTest extends Unit
{
    public function testNativeOptimisticLocking(): void
    {
        $transaction = Religion::getDb()->beginTransaction();
        try {
            $record = new Religion(['title' => 'Optimistic locking test']);
            $record->load(['Religion' => ['verlock' => 99, 'title' => 'Optimistic locking test']]);
            $this->assertNull($record->verlock);
            $this->assertSame('verlock', $record->optimisticLock());
            $this->assertInstanceOf(\yii\behaviors\OptimisticLockBehavior::class, $record->getBehavior('optimisticLock'));
            $this->assertTrue($record->save(false));
            $this->assertSame(0, $record->verlock);
            $this->assertSame(0, $record->getOldAttribute('verlock'));
            $stale = Religion::findOne($record->id);
            $this->assertNotNull($stale);

            $record->description = 'First update';
            $this->assertSame(1, $record->update(false, ['description']));
            $this->assertSame(1, $record->verlock);
            $this->assertSame(1, (int) Religion::findOne($record->id)->verlock);
            $before = Religion::findOne($record->id)->getAttributes();
            $stale->description = 'Stale correction';
            try {
                $stale->save(false);
                $this->fail('Expected a stale object exception.');
            } catch (StaleObjectException $exception) {
                $this->assertSame($before, Religion::findOne($record->id)->getAttributes());
            }
            $this->assertFalse($stale->softDelete());
            $this->assertSame($before, Religion::findOne($record->id)->getAttributes());

            $partial = Religion::find()->select(['id', 'title'])->byId($record->id)->one();
            $partial->title = 'Partial correction';
            try {
                $partial->save(false);
                $this->fail('Expected a missing lock version to be rejected.');
            } catch (StaleObjectException $exception) {
                $this->assertSame($before, Religion::findOne($record->id)->getAttributes());
            }

            $this->assertTrue($record->refresh());
            $this->assertTrue($record->save());
            $this->assertSame(1, (int) $record->verlock);
            $record->description = 'Second update';
            $this->assertTrue($record->save());
            $this->assertSame(2, (int) $record->verlock);
            $this->assertTrue($record->softDelete());
            $this->assertSame(3, (int) $record->verlock);
            $deleted = Religion::find()->deleted()->byId($record->id)->one();
            $this->assertNotNull($deleted);
            $this->assertTrue($record->restore());
            $this->assertSame(4, (int) $record->verlock);
            $this->assertFalse($deleted->restore());
            $this->assertSame(4, (int) Religion::findOne($record->id)->verlock);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testNewRecordAttributeState(): void
    {
        $record = new Resident([
            'resident_name' => 'Attribute state test',
            'notes' => null,
            'sex_code' => 0,
            'birth_place' => '',
        ]);
        $expected = [
            'resident_name' => 'Attribute state test',
            'notes' => null,
            'sex_code' => 0,
            'birth_place' => '',
        ];

        $this->assertTrue($record->getIsNewRecord());
        $this->assertSame([], $record->getOldAttributes());
        $this->assertAttributeStateSame($expected, $record->getDirtyAttributes());
        $state = $record->captureAttributeState();
        $this->assertAttributeStateSame($expected, $state);
        $this->assertArrayHasKey('notes', $state);
        foreach (['id', 'uuid', 'is_deleted', 'created_at', 'updated_at'] as $attribute) {
            $this->assertArrayNotHasKey($attribute, $state);
        }
        $this->assertTrue($record->getIsNewRecord());
        $this->assertSame([], $record->getOldAttributes());
        $this->assertAttributeStateSame($expected, $record->getDirtyAttributes());

        // Simulate attributes introduced by an attempted persistence operation.
        $record->id = 123;
        $record->uuid = 'temporary';
        $record->is_deleted = 0;
        $record->notes = 'Temporary notes';
        $record->setOldAttributes($record->getDirtyAttributes());
        $this->assertFalse($record->getIsNewRecord());

        $record->restoreAttributeState($state, null);
        $this->assertTrue($record->getIsNewRecord());
        $this->assertSame([], $record->getOldAttributes());
        $this->assertAttributeStateSame($expected, $record->captureAttributeState());
        $this->assertAttributeStateSame($expected, $record->getDirtyAttributes());
        $this->assertNull($record->id);
        $this->assertNull($record->uuid);
        $this->assertNull($record->is_deleted);
    }

    public function testExistingRecordAttributeState(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $record = new Resident([
                'resident_name' => 'Persisted attribute state',
                'notes' => 'Original notes',
            ]);
            $this->assertTrue($record->save(), json_encode($record->getErrors()));
            $this->assertTrue($record->refresh());
            $id = $record->id;
            $original = $record->getAttributes();
            $old = $record->getOldAttributes();
            $record->notes = null;
            $record->birth_place = '';
            $dirty = $record->getDirtyAttributes();
            $this->assertArrayHasKey('notes', $dirty);
            $this->assertNull($dirty['notes']);
            $this->assertSame('', $dirty['birth_place']);
            $expected = $record->getAttributes();

            $state = $record->captureAttributeState();
            $this->assertAttributeStateSame($expected, $state);
            $this->assertFalse($record->getIsNewRecord());
            $this->assertAttributeStateSame($old, $record->getOldAttributes());
            $this->assertAttributeStateSame($dirty, $record->getDirtyAttributes());

            $record->id = $id + 1;
            $record->notes = 'Temporary notes';
            $record->is_deleted = 1;
            $record->setOldAttributes($record->getAttributes());
            $record->restoreAttributeState($state, $old);

            $this->assertFalse($record->getIsNewRecord());
            $this->assertSame($id, $record->getPrimaryKey());
            $this->assertAttributeStateSame($expected, $record->getAttributes());
            $this->assertAttributeStateSame($state, $record->captureAttributeState());
            $this->assertAttributeStateSame($old, $record->getOldAttributes());
            $this->assertAttributeStateSame($dirty, $record->getDirtyAttributes());
            $this->assertAttributeStateSame($original, Resident::findOne($id)->getAttributes());

            // A partially selected persisted record must retain its sparse state too.
            $partial = Resident::find()->select(['id', 'resident_name', 'notes'])->byId($id)->one();
            $this->assertNotNull($partial);
            $partial->notes = null;
            $partialOld = $partial->getOldAttributes();
            $partialDirty = $partial->getDirtyAttributes();
            $partialState = $partial->captureAttributeState();
            $this->assertArrayHasKey('notes', $partialState);
            $this->assertNull($partialState['notes']);
            $this->assertArrayNotHasKey('is_deleted', $partialState);
            $partial->is_deleted = 0;
            $partial->restoreAttributeState($partialState, $partialOld);
            $this->assertAttributeStateSame($partialState, $partial->captureAttributeState());
            $this->assertAttributeStateSame($partialOld, $partial->getOldAttributes());
            $this->assertAttributeStateSame($partialDirty, $partial->getDirtyAttributes());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testRestoreAttributeStateAfterFailedMutation(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $record = new Family(['notes' => null]);
            $state = $record->captureAttributeState();
            $this->assertSame(['notes' => null], $state);

            $failure = static function (): void {
                throw new RuntimeException('Injected family write failure');
            };

            $record->on(ActiveRecord::EVENT_AFTER_INSERT, $failure);
            $count = Family::find()->withDeleted()->count();
            try {
                $this->assertInjectedFailure(static fn () => $record->save(false));
            } finally {
                $record->off(ActiveRecord::EVENT_AFTER_INSERT, $failure);
            }

            $this->assertTrue($record->getIsNewRecord());
            $this->assertSame([], $record->getOldAttributes());
            $this->assertAttributeStateSame($state, $record->captureAttributeState());
            $this->assertAttributeStateSame($state, $record->getDirtyAttributes());
            $this->assertSame($count, Family::find()->withDeleted()->count());
            $this->assertTrue($record->save(), json_encode($record->getErrors()));
            $this->assertTrue($record->refresh());
            $this->assertSame(0, (int) $record->is_deleted);
            $this->assertNotEmpty($record->uuid);
            $this->assertNotEmpty($record->created_at);
            $this->assertSame((int) $count + 1, (int) Family::find()->withDeleted()->count());

            $before = $record->getAttributes();
            $old = $record->getOldAttributes();
            $record->notes = 'Retry after update failure';
            $state = $record->captureAttributeState();
            $dirty = $record->getDirtyAttributes();
            $record->on(ActiveRecord::EVENT_AFTER_UPDATE, $failure);
            try {
                $this->assertInjectedFailure(static fn () => $record->save(false));
            } finally {
                $record->off(ActiveRecord::EVENT_AFTER_UPDATE, $failure);
            }

            $this->assertFalse($record->getIsNewRecord());
            $this->assertAttributeStateSame($state, $record->captureAttributeState());
            $this->assertAttributeStateSame($old, $record->getOldAttributes());
            $this->assertAttributeStateSame($dirty, $record->getDirtyAttributes());
            $this->assertAttributeStateSame($before, Family::findOne($record->id)->getAttributes());
            $this->assertTrue($record->save(), json_encode($record->getErrors()));
            $this->assertTrue($record->refresh());
            $this->assertSame('Retry after update failure', $record->notes);
            $this->assertSame(0, (int) $record->is_deleted);
            $this->assertSame($before['uuid'], $record->uuid);
            $this->assertSame($before['created_at'], $record->created_at);
            $this->assertSame([], $record->getDirtyAttributes());
        } finally {
            $transaction->rollBack();
        }
    }

    /** Attribute maps must match exactly, irrespective of key insertion order. */
    private function assertAttributeStateSame(array $expected, array $actual): void
    {
        ksort($expected);
        ksort($actual);

        $this->assertSame($expected, $actual);
    }

    private function assertInjectedFailure(callable $operation): void
    {
        try {
            $operation();
            $this->fail('Expected the injected write failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Injected family write failure', $exception->getMessage());
        }
    }
}
