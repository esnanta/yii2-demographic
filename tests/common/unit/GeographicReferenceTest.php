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
}
