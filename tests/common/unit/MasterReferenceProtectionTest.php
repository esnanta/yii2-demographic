<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Disability;
use common\models\District;
use common\models\Education;
use common\models\Family;
use common\models\Income;
use common\models\Nationality;
use common\models\Occupation;
use common\models\Province;
use common\models\Regency;
use common\models\Religion;
use common\models\ResidentDisability;
use common\models\Village;
use common\models\Resident;

class MasterReferenceProtectionTest extends Unit
{
    public function testReferencedMasterCannotBeDeleted(): void
    {
        $transaction = Religion::getDb()->beginTransaction();
        try {
            $religion = new Religion(['title' => 'Reference protection test']);
            $this->assertTrue($religion->save());
            $resident = new Resident(['resident_name' => 'Reference test', 'religion_id' => $religion->id]);
            $this->assertTrue($resident->save());
            $this->assertFalse($religion->softDelete());
            $this->assertTrue($religion->hasErrors('title'));
            $this->assertTrue(Religion::find()->byId($religion->id)->exists());
            $this->assertTrue($resident->softDelete());
            $this->assertTrue($religion->softDelete());
            $this->assertFalse(Religion::find()->byId($religion->id)->exists());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testAllMasterDependenciesProtectPersistedRecords(): void
    {
        $transaction = Religion::getDb()->beginTransaction();
        try {
            // Seeded income ranges may cover all amounts; isolate fixtures in this transaction.
            foreach (Income::find()->all() as $row) {
                Income::updateAll(['is_deleted' => 1], ['id' => $row->id]);
            }
            $masters = [
                'religion_id' => new Religion(['title' => 'Dependency religion']),
                'education_id' => new Education(['title' => 'Dependency education']),
                'occupation_id' => new Occupation(['title' => 'Dependency occupation']),
                'nationality_id' => new Nationality(['title' => 'Dependency nationality']),
                'income_id' => new Income(['title' => 'Dependency income', 'min_amount' => 10, 'max_amount' => 20]),
            ];
            $attributes = ['resident_name' => 'Master dependency resident'];
            foreach ($masters as $field => $master) {
                $this->assertTrue($master->save(), json_encode($master->getErrors()));
                $attributes[$field] = $master->id;
            }
            $resident = new Resident($attributes);
            $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
            $disability = new Disability(['title' => 'Dependency disability']);
            $this->assertTrue($disability->save());
            $pair = new ResidentDisability(['resident_id' => $resident->id, 'disability_id' => $disability->id]);
            $this->assertTrue($pair->save(), json_encode($pair->getErrors()));
            $province = new Province(['title' => 'Dependency province']);
            $this->assertTrue($province->save());
            $regency = new Regency(['title' => 'Dependency regency', 'province_id' => $province->id]);
            $this->assertTrue($regency->save());
            $district = new District(['title' => 'Dependency district', 'regency_id' => $regency->id]);
            $this->assertTrue($district->save());
            $village = new Village(['title' => 'Dependency village', 'district_id' => $district->id]);
            $this->assertTrue($village->save());
            $geography = [
                'province_id' => $province, 'regency_id' => $regency,
                'district_id' => $district, 'village_id' => $village,
            ];
            $families = [];
            // Exercise each direct geographic family dependency independently of its child references.
            foreach ($geography as $field => $master) {
                $familyAttributes = [];
                foreach ($geography as $parentField => $parent) {
                    $familyAttributes[$parentField] = $parent->id;
                    if ($parentField === $field) {
                        break;
                    }
                }
                $family = new Family($familyAttributes);
                $this->assertTrue($family->save(), json_encode($family->getErrors()));
                $families[] = $family;
            }
            $records = array_merge(array_values($masters), [$resident, $disability, $pair],
                array_values($geography), $families);
            $snapshot = static function () use ($records): array {
                return array_map(static fn ($record) =>
                    $record::find()->withDeleted()->byId($record->id)->asArray()->one(), $records);
            };
            $assertProtected = function ($master) use ($snapshot): void {
                $before = $snapshot();
                $state = $master->captureAttributeState();
                $old = $master->getOldAttributes();
                $this->assertFalse($master->softDelete());
                $this->assertTrue($master->hasErrors('title'));
                $this->assertSame($before, $snapshot());
                $this->assertSame($state, $master->captureAttributeState());
                $this->assertSame($old, $master->getOldAttributes());
            };
            $assertDeleted = function ($master): void {
                $before = $master::findOne($master->id)->getAttributes();
                $this->assertTrue($master->softDelete(), json_encode($master->getErrors()));
                $after = $master::find()->deleted()->byId($master->id)->one();
                $this->assertNotNull($after);
                $this->assertSame($before['uuid'], $after->uuid);
                $this->assertSame((int) $before['verlock'] + 1, (int) $after->verlock);
                $this->assertFalse($master::find()->byId($master->id)->exists());
            };

            foreach ($masters as $master) {
                $assertProtected($master);
            }
            $assertProtected($disability);
            $this->assertTrue($pair->softDelete());
            $assertDeleted($disability);
            $this->assertTrue($resident->softDelete());
            foreach ($masters as $master) {
                $assertDeleted($master);
            }

            foreach ($geography as $master) {
                $assertProtected($master);
            }
            // Remove family references first to isolate the geographic child dependencies.
            foreach (array_reverse($families) as $family) {
                $this->assertTrue($family->softDelete());
            }
            foreach ([$province, $regency, $district] as $master) {
                $assertProtected($master);
            }
            foreach ($families as $family) {
                $this->assertTrue($family->restore(), json_encode($family->getErrors()));
            }
            // Each child remains protected by its own family after deeper children are archived.
            foreach (array_reverse(array_values($geography)) as $index => $master) {
                $assertProtected($master);
                $this->assertTrue($families[3 - $index]->softDelete());
                if ($index < 3) {
                    $parent = array_values($geography)[2 - $index];
                    $assertProtected($parent);
                }
                $assertDeleted($master);
            }
        } finally {
            $transaction->rollBack();
        }
    }

    public function testSimpleMasterRestoreDiscardsUnsavedEdits(): void
    {
        $transaction = \common\models\Religion::getDb()->beginTransaction();
        try {
            foreach ([
                \common\models\Religion::class, \common\models\Education::class,
                \common\models\Occupation::class, \common\models\Nationality::class,
                \common\models\Disability::class, \common\models\Province::class,
            ] as $class) {
                $record = new $class(['title' => 'Original restore state', 'description' => 'Original description']);
                $this->assertTrue($record->save(), json_encode($record->getErrors()));
                $this->assertTrue($record->refresh());
                $this->assertTrue($record->softDelete());
                $stale = $class::find()->deleted()->byId($record->id)->one();
                $before = $stale->getAttributes();
                $record->title = 'Unsaved correction';
                $record->description = null;
                $record->addError('title', 'Previous error');
                $this->assertTrue($record->restore());
                $this->assertFalse($record->hasErrors());
                $this->assertSame([], $record->getDirtyAttributes());
                $this->assertSame($record->getAttributes(), $class::findOne($record->id)->getAttributes());
                foreach ($before as $field => $value) {
                    if (!in_array($field, ['is_deleted', 'deleted_at', 'deleted_by', 'updated_at', 'updated_by', 'verlock'], true)) {
                        $this->assertSame($value, $record->$field);
                    }
                }
                $this->assertSame((int) $before['verlock'] + 1, (int) $record->verlock);
                $this->assertSame(0, (int) $record->is_deleted);
                $this->assertNull($record->deleted_at);
                $this->assertNull($record->deleted_by);
                $this->assertTrue($record->softDelete());
                $snapshot = $class::find()->deleted()->byId($record->id)->asArray()->one();
                $stale->title = 'Stale correction';
                $state = $stale->captureAttributeState();
                $old = $stale->getOldAttributes();
                $this->assertFalse($stale->restore());
                $this->assertSame($state, $stale->captureAttributeState());
                $this->assertSame($old, $stale->getOldAttributes());
                $this->assertSame($snapshot, $class::find()->deleted()->byId($record->id)->asArray()->one());
            }
        } finally {
            $transaction->rollBack();
        }
    }

}
