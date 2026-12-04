<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Resident;

class ResidentMassAssignmentTest extends Unit
{
    public function testInternalAndDerivedAttributesAreNotMassAssignable(): void
    {
        $resident = new Resident();
        $protected = [
            'id' => 99,
            'uuid' => '00000000-0000-4000-8000-000000000099',
            'created_at' => '2020-01-01 00:00:00',
            'created_by' => 99,
            'updated_at' => '2020-01-01 00:00:00',
            'updated_by' => 99,
            'is_deleted' => 1,
            'deleted_at' => '2020-01-01 00:00:00',
            'deleted_by' => 99,
            'life_status' => 2,
            'marital_status' => 2,
        ];
        $before = $resident->getAttributes(array_keys($protected));
        $this->assertTrue($resident->loadSafely([
            $resident->formName() => $protected + [
                'resident_name' => 'Allowed name',
                'notes' => 'Allowed notes',
            ],
        ]));
        $this->assertSame($before, $resident->getAttributes(array_keys($protected)));
        $this->assertSame('Allowed name', $resident->resident_name);
        $this->assertSame('Allowed notes', $resident->notes);
    }
}
