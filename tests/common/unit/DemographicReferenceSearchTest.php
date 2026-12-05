<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Resident;
use common\models\Family;

class DemographicReferenceSearchTest extends Unit
{
    public function testResidentNameAndNikLookup(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $name = 'Synthetic resident lookup ' . bin2hex(random_bytes(5));
            $prefix = '000' . random_int(100000000, 999999999);
            $expected = [];
            for ($i = 1; $i <= 22; $i++) {
                $nik = $prefix . sprintf('%04d', $i);
                $resident = new Resident(['resident_name' => $name, 'identity_number' => $nik]);
                $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
                $expected[] = ['id' => (string) $resident->id, 'text' => $name . ' (' . $nik . ')'];
            }
            $this->assertTrue($resident->softDelete());
            array_pop($expected);
            $this->assertSame(['results' => array_slice($expected, 0, 20), 'pagination' => ['more' => true]], Resident::searchReferences($name));
            $this->assertSame(['results' => array_slice($expected, 20), 'pagination' => ['more' => false]], Resident::searchReferences($name, 2));
            $this->assertSame(array_slice($expected, 0, 20), Resident::searchReferences($prefix)['results']);
            $this->assertSame([$expected[0]], Resident::searchReferences($prefix . '0001')['results']);
            $this->assertSame([$expected[0]['id'] => $expected[0]['text']], Resident::selectedReferenceOptions($expected[0]['id']));
            $this->assertSame([], Resident::selectedReferenceOptions($resident->id));
            $this->assertSame([], Resident::searchReferences($prefix . '0022')['results']);
            $withoutNik = new Resident(['resident_name' => $name . ' without NIK']);
            $this->assertTrue($withoutNik->save(), json_encode($withoutNik->getErrors()));
            $this->assertSame([$withoutNik->id => $withoutNik->resident_name], Resident::selectedReferenceOptions($withoutNik->id));
            $this->assertSame($expected[0]['text'], Resident::referenceOptions()[$expected[0]['id']]);
            foreach ([['x', 1], [$name, 0], [$name, 1001], [str_repeat('a', 101), 1], [$name, 1000]] as [$term, $page]) {
                $this->assertSame(['results' => [], 'pagination' => ['more' => false]], Resident::searchReferences($term, $page));
            }
        } finally {
            $transaction->rollBack();
        }
    }

    public function testFamilyReferencePaginationAndActiveScope(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $prefix = '000' . random_int(100000000, 999999999);
            $expected = [];
            for ($i = 1; $i <= 22; $i++) {
                $number = $prefix . sprintf('%04d', $i);
                $family = new Family(['family_register_number' => $number]);
                $this->assertTrue($family->save(), json_encode($family->getErrors()));
                $expected[] = ['id' => (string) $family->id, 'text' => $number];
            }
            $this->assertTrue($family->softDelete());
            array_pop($expected);
            $this->assertSame(['results' => array_slice($expected, 0, 20), 'pagination' => ['more' => true]], Family::searchReferences($prefix));
            $this->assertSame(['results' => array_slice($expected, 20), 'pagination' => ['more' => false]], Family::searchReferences($prefix, 2));
            $this->assertSame([$expected[0]], Family::searchReferences($expected[0]['text'])['results']);
            $this->assertSame([], Family::selectedReferenceOptions($family->id));
            $unnumbered = new Family();
            $this->assertTrue($unnumbered->save(), json_encode($unnumbered->getErrors()));
            $label = '#' . $unnumbered->id;
            $this->assertSame([['id' => (string) $unnumbered->id, 'text' => $label]], Family::searchReferences($label)['results']);
            $this->assertSame([$unnumbered->id => $label], Family::selectedReferenceOptions($unnumbered->id));
            foreach ([['x', 1], [$prefix, 0], [$prefix, 1001], [str_repeat('a', 101), 1]] as [$term, $page]) {
                $this->assertSame(['results' => [], 'pagination' => ['more' => false]], Family::searchReferences($term, $page));
            }
        } finally {
            $transaction->rollBack();
        }
    }
}
