<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Disability;
use common\models\Resident;
use common\models\ResidentDisability;

class ResidentDisabilityTest extends Unit
{
    public function testUniquePairAndRestore(): void
    {
        $transaction = ResidentDisability::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'Test resident']);
            $this->assertTrue($resident->save());
            $disability = new Disability(['title' => 'Test disability']);
            $this->assertTrue($disability->save());

            $attributes = [
                'resident_id' => $resident->id,
                'disability_id' => $disability->id,
            ];
            $record = new ResidentDisability($attributes + ['notes' => 'Original notes']);
            $this->assertTrue($record->save());
            $id = $record->id;
            $uuid = $record->uuid;

            $duplicate = new ResidentDisability($attributes);
            $this->assertFalse($duplicate->validate());
            $this->assertTrue($record->softDelete());
            $this->assertNull(ResidentDisability::find()->byId($id)->one());
            $this->assertFalse($duplicate->validate());
            $this->assertSame((string) $id, (string) $duplicate->findDeletedPair()->id);

            $this->assertTrue($disability->softDelete());
            $deleted = $duplicate->findDeletedPair();
            $this->assertFalse($deleted->restore());
            $this->assertTrue($deleted->hasErrors('disability_id'));
            $this->assertTrue($disability->restore());

            // Retry the same instance after a failed restore; dirty input must not replace the persisted pair.
            $deleted->notes = 'Unsaved notes';
            $this->assertTrue($deleted->restore());
            $this->assertSame('Original notes', $deleted->notes);
            $this->assertFalse($deleted->restore());
            $restored = ResidentDisability::find()->byResident((int) $resident->id)
                ->byDisability((int) $disability->id)->one();
            $this->assertNotNull($restored);
            $this->assertSame((string) $id, (string) $restored->id);
            $this->assertSame($uuid, $restored->uuid);
            $this->assertSame('Original notes', $restored->notes);
            $this->assertSame(1, (int) ResidentDisability::find()->withDeleted()
                ->byResident((int) $resident->id)->byDisability((int) $disability->id)->count());

            $other = new Disability(['title' => 'Second test disability']);
            $this->assertTrue($other->save());
            $second = new ResidentDisability(['resident_id' => $resident->id, 'disability_id' => $other->id]);
            $this->assertTrue($second->save());
            $restored->notes = 'Corrected notes';
            $this->assertTrue($restored->save());
            $restored->disability_id = $other->id;
            $this->assertFalse($restored->save());
            $this->assertTrue($second->softDelete());
            $this->assertFalse($restored->save());
            $this->assertSame((int) $disability->id, (int) ResidentDisability::find()->byId($id)->one()->disability_id);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testRestorePreservesPersistedPairAndLifecycleState(): void
    {
        $transaction = ResidentDisability::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'Disability lifecycle resident']);
            $alternate = new Resident(['resident_name' => 'Disability lifecycle alternate']);
            $disability = new Disability(['title' => 'Disability lifecycle original']);
            $other = new Disability(['title' => 'Disability lifecycle alternate']);
            foreach ([$resident, $alternate, $disability, $other] as $model) {
                $this->assertTrue($model->save(), json_encode($model->getErrors()));
            }
            $pair = new ResidentDisability([
                'resident_id' => $resident->id, 'disability_id' => $disability->id,
                'notes' => 'Original lifecycle notes',
            ]);
            $this->assertTrue($pair->save());
            $this->assertTrue($pair->refresh());
            $records = [$resident, $alternate, $disability, $other, $pair];
            $snapshot = static fn (): array => array_map(static fn ($model) =>
                $model::find()->withDeleted()->byId($model->id)->asArray()->one(), $records);
            $before = $snapshot();
            $this->assertFalse($resident->softDelete());
            $this->assertFalse($disability->softDelete());
            $this->assertSame($before, $snapshot());

            $this->assertTrue($pair->softDelete());
            $this->assertTrue($resident->softDelete());
            $this->assertTrue($disability->softDelete());
            $pair->resident_id = $alternate->id;
            $pair->disability_id = $other->id;
            $pair->notes = 'Unsaved replacement';
            $state = $pair->captureAttributeState();
            $old = $pair->getOldAttributes();
            $before = $snapshot();
            $this->assertFalse($pair->restore());
            $this->assertTrue($pair->hasErrors('resident_id'));
            $this->assertTrue($pair->hasErrors('disability_id'));
            $this->assertSame($before, $snapshot());
            $this->assertSame($state, $pair->captureAttributeState());
            $this->assertSame($old, $pair->getOldAttributes());

            $this->assertTrue($resident->restore());
            $before = $snapshot();
            $this->assertFalse($pair->restore());
            $this->assertFalse($pair->hasErrors('resident_id'));
            $this->assertTrue($pair->hasErrors('disability_id'));
            $this->assertSame($before, $snapshot());
            $this->assertTrue($disability->restore());

            $stale = ResidentDisability::find()->deleted()->byId($pair->id)->one();
            $this->assertNotNull($stale);
            $previous = $stale->getAttributes();
            $this->assertTrue($pair->restore(), json_encode($pair->getErrors()));
            $this->assertFalse($pair->hasErrors());
            foreach (['id', 'uuid', 'resident_id', 'disability_id', 'notes', 'created_at', 'created_by'] as $field) {
                $this->assertSame($previous[$field], $pair->$field);
            }
            $this->assertSame((int) $previous['verlock'] + 1, (int) $pair->verlock);
            $this->assertSame(0, (int) $pair->is_deleted);
            $this->assertNull($pair->deleted_at);
            $this->assertNull($pair->deleted_by);
            $this->assertSame([], $pair->getDirtyAttributes());
            $this->assertSame($pair->getAttributes(), ResidentDisability::findOne($pair->id)->getAttributes());
            $this->assertSame(1, (int) ResidentDisability::find()->withDeleted()
                ->byResident((int) $resident->id)->byDisability((int) $disability->id)->count());
            $this->assertTrue($pair->softDelete());
            $before = $snapshot();
            $this->assertFalse($stale->restore());
            $this->assertSame($before, $snapshot());
            $this->assertTrue($pair->restore());
        } finally {
            $transaction->rollBack();
        }
    }
}
