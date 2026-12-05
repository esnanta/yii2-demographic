<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\District;
use common\models\Family;
use common\models\Province;
use common\models\Regency;
use common\models\Village;

class GeographicReferenceTest extends Unit
{
    public function testDependentOptionsAndFamilyHierarchy(): void
    {
        $transaction = Province::getDb()->beginTransaction();
        try {
            $a = new Province(['title' => 'Geographic test A']);
            $b = new Province(['title' => 'Geographic test B']);
            $this->assertTrue($a->save());
            $this->assertTrue($b->save());
            $ra = new Regency(['title' => 'Regency A', 'province_id' => $a->id]);
            $rb = new Regency(['title' => 'Regency B', 'province_id' => $b->id]);
            $this->assertTrue($ra->save());
            $this->assertTrue($rb->save());
            $da = new District(['title' => 'District A', 'regency_id' => $ra->id]);
            $db = new District(['title' => 'District B', 'regency_id' => $rb->id]);
            $this->assertTrue($da->save());
            $this->assertTrue($db->save());
            $va = new Village(['title' => 'Village A', 'district_id' => $da->id]);
            $vb = new Village(['title' => 'Village B', 'district_id' => $db->id]);
            $this->assertTrue($va->save());
            $this->assertTrue($vb->save());

            $this->assertSame([$ra->id => 'Regency A'], Regency::referenceOptionsByProvince($a->id));
            $this->assertSame([$da->id => 'District A'], District::referenceOptionsByRegency($ra->id));
            $this->assertSame([$va->id => 'Village A'], Village::referenceOptionsByDistrict($da->id));
            $this->assertSame([], Regency::referenceOptionsByProvince(null));
            $this->assertSame([], District::referenceOptionsByRegency(-1));
            $this->assertSame([], Village::referenceOptionsByDistrict([$da->id]));

            $family = new Family([
                'province_id' => $a->id,
                'regency_id' => $ra->id,
                'district_id' => $da->id,
                'village_id' => $va->id,
            ]);
            $this->assertTrue($family->validate());
            $family->village_id = $vb->id;
            $this->assertFalse($family->validate());
            $this->assertTrue($family->hasErrors('village_id'));

            $this->assertTrue($va->softDelete());
            $this->assertSame([], Village::referenceOptionsByDistrict($da->id));
            $this->assertTrue($da->softDelete());
            $this->assertSame([], District::referenceOptionsByRegency($ra->id));
            $this->assertSame([], Village::referenceOptionsByDistrict($da->id));
        } finally {
            $transaction->rollBack();
        }
    }

    public function testRestoreRequiresPersistedActiveParent(): void
    {
        $transaction = Province::getDb()->beginTransaction();
        try {
            $chains = [];
            foreach (['A', 'B'] as $suffix) {
                $province = new Province(['title' => 'Restore province ' . $suffix]);
                $this->assertTrue($province->save());
                $regency = new Regency(['title' => 'Restore regency ' . $suffix, 'province_id' => $province->id]);
                $this->assertTrue($regency->save());
                $district = new District(['title' => 'Restore district ' . $suffix, 'regency_id' => $regency->id]);
                $this->assertTrue($district->save());
                $village = new Village(['title' => 'Restore village ' . $suffix, 'district_id' => $district->id]);
                $this->assertTrue($village->save());
                $chains[] = [$province, $regency, $district, $village];
            }
            [$original, $alternate] = $chains;
            $snapshot = static function () use ($chains): array {
                $rows = [];
                foreach ($chains as $chain) {
                    foreach ($chain as $record) {
                        $rows[] = $record::find()->withDeleted()->byId($record->id)->asArray()->one();
                    }
                }
                return $rows;
            };

            // Deactivate the hierarchy bottom-up without touching the alternate hierarchy.
            foreach (array_reverse($original) as $record) {
                $this->assertTrue($record->softDelete(), json_encode($record->getErrors()));
            }
            $fields = ['province_id', 'regency_id', 'district_id'];
            foreach ($fields as $index => $field) {
                $child = $original[$index + 1];
                $before = $snapshot();
                $child->$field = $alternate[$index]->id;
                $child->title = 'Unsaved geographic correction';
                $state = $child->captureAttributeState();
                $old = $child->getOldAttributes();
                $this->assertFalse($child->restore());
                $this->assertTrue($child->hasErrors($field));
                $this->assertSame($before, $snapshot());
                $this->assertSame($state, $child->captureAttributeState());
                $this->assertSame($old, $child->getOldAttributes());
                $this->assertFalse($child::find()->byId($child->id)->exists());
            }

            // Restore top-down; a stale deleted instance must not overwrite the restored row.
            $this->assertTrue($original[0]->restore());
            foreach ($fields as $index => $field) {
                $child = $original[$index + 1];
                $persisted = $child::find()->deleted()->byId($child->id)->one();
                $this->assertNotNull($persisted);
                $stale = $child::find()->deleted()->byId($child->id)->one();
                $this->assertNotNull($stale);
                // Advance the version while keeping the row deleted, using the real lifecycle.
                $this->assertTrue($persisted->restore(), json_encode($persisted->getErrors()));
                $this->assertTrue($persisted->softDelete(), json_encode($persisted->getErrors()));
                $before = $snapshot();
                $this->assertFalse($stale->restore());
                $this->assertSame($before, $snapshot());
                $this->assertFalse($child->restore());
                $this->assertSame($before, $snapshot());

                $current = $child::find()->deleted()->byId($child->id)->one();
                $this->assertNotNull($current);
                $previous = $current->getAttributes();
                $current->$field = $alternate[$index]->id;
                $current->title = 'Unsaved geographic correction';
                $this->assertTrue($current->restore(), json_encode($current->getErrors()));
                $this->assertSame((int) $original[$index]->id, (int) $current->$field);
                $this->assertSame($previous['title'], $current->title);
                $this->assertSame($previous['uuid'], $current->uuid);
                $this->assertSame($previous['id'], $current->id);
                $this->assertSame($previous['created_at'], $current->created_at);
                $this->assertSame($previous['created_by'], $current->created_by);
                $this->assertSame((int) $previous['verlock'] + 1, (int) $current->verlock);
                $this->assertSame(0, (int) $current->is_deleted);
                $this->assertNull($current->deleted_at);
                $this->assertNull($current->deleted_by);
                $this->assertSame([], $current->getDirtyAttributes());
                $this->assertSame($current->getAttributes(), $current::findOne($current->id)->getAttributes());
                $original[$index + 1] = $current;
            }
        } finally {
            $transaction->rollBack();
        }
    }
}
