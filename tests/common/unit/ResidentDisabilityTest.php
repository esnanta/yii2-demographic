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
}
