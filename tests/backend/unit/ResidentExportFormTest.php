<?php

namespace tests\backend\unit;

use backend\models\ResidentExportForm;
use backend\models\search\ResidentSearch;
use Codeception\Test\Unit;
use common\models\Resident;
use Yii;
use yii\base\InvalidConfigException;

class ResidentExportFormTest extends Unit
{
    private function form(string $field = 'resident_name', string $prefix = 'Synthetic'): ResidentExportForm
    {
        return new ResidentExportForm(['primaryField' => $field, 'rangeStart' => $prefix, 'rangeEnd' => $prefix]);
    }

    public function testPrimaryAndColumnValidation(): void
    {
        $this->assertFalse((new ResidentExportForm())->validate());
        foreach (array_slice(ResidentExportForm::PRIMARY_FIELDS, 0, 4, true) as $field => $length) {
            $form = $this->form($field, '  Example  ');
            $this->assertTrue($form->validate(), json_encode($form->errors));
            $this->assertSame('Example', $form->rangeStart);
            $form->rangeStart = str_repeat('x', $length + 1);
            $this->assertFalse($form->validate());
        }
        foreach ([' ', '', [], 123] as $value) {
            $form = $this->form();
            $form->rangeStart = $value;
            $this->assertFalse($form->validate());
        }
        foreach ([[], ['uuid'], ['resident_name', 'resident_name'], [['resident_name']], 'resident_name'] as $columns) {
            $form = $this->form();
            $form->selectedColumns = $columns;
            $this->assertFalse($form->validate());
        }
        $form = $this->form();
        $form->primaryField = ['resident_name'];
        $this->assertFalse($form->validate());
        $form = $this->form('id');
        $this->assertFalse($form->validate());
        $form = new ResidentExportForm(['religion_id' => 1, 'income_id' => 1]);
        $this->assertFalse($form->validate());
        $form = $this->form();
        $form->religion_id = [];
        $this->assertFalse($form->validate());
        $form = $this->form();
        $this->assertTrue($form->load(['ResidentExportForm' => ['primaryField' => 'resident_name', 'rangeStart' => 'A', 'rangeEnd' => 'A']]));
        $this->assertFalse($form->validate());
    }

    public function testTypedRanges(): void
    {
        foreach ([
            ['resident_name', 'Budi', 'Anton', false],
            ['resident_name', 'anton', 'Anton', true],
            ['identity_number', '0000000000000001', '0000000000000002', true],
            ['identity_number', '0000000000000002', '0000000000000001', false],
            ['identity_number', '1', '2', false],
            ['birth_date', '2000-02-29', '2001-01-01', true],
            ['birth_date', '2001-02-29', '2002-01-01', false],
            ['birth_date', '2001-01-01', '2000-01-01', false],
            ['birth_date', '2000-01-01', '', false],
        ] as [$field, $start, $end, $valid]) {
            $form = $this->form($field, $start);
            $form->rangeEnd = $end;
            $this->assertSame($valid, $form->validate(), json_encode($form->errors));
        }
    }

    public function testDimensionsAndLimits(): void
    {
        $form = $this->form();
        $this->assertSame(3715, $form->dimensions(742)['totalCells']);
        $this->assertSame(37.15, $form->dimensions(742)['cellQuotaPercent']);
        $this->assertTrue($form->dimensions(742)['allowed']);
        $this->assertFalse($form->dimensions(0)['allowed']);
        $this->assertTrue($form->dimensions(999)['allowed']);
        $this->assertTrue($form->dimensions(1000)['allowed']);
        $this->assertFalse($form->dimensions(1001)['allowed']);
        $form->selectedColumns = ResidentExportForm::COLUMNS;
        $this->assertSame(14117, $form->dimensions(742)['totalCells']);
        $this->assertSame(525, $form->dimensions(742)['maxResidents']);
        $this->assertFalse($form->dimensions(742)['allowed']);
        $this->assertTrue($form->dimensions(525)['allowed']);
        $this->assertFalse($form->dimensions(526)['allowed']);
        $form->selectedColumns = array_slice(ResidentExportForm::COLUMNS, 0, 9);
        $this->assertSame(10000, $form->dimensions(999)['totalCells']);
        $this->assertTrue($form->dimensions(999)['allowed']);
        $this->assertFalse($form->dimensions(1000)['allowed']);
        $previous = Yii::$app->params;
        try {
            Yii::$app->params['residentExportMaxCells'] = 0;
            $this->expectException(InvalidConfigException::class);
            $form->limits();
        } finally {
            Yii::$app->params = $previous;
        }
    }

    public function testBoundedQueryLiteralRangeOptionalFiltersAndActiveScope(): void
    {
        $tag = 'ExportTest-' . bin2hex(random_bytes(8));
        $db = Resident::getDb();
        $ids = [];
        foreach ([
            [$tag . '%_!\\ B', 1, 0],
            [$tag . '%_!\\ A', 2, 0],
            [$tag . '%_!\\ A', 1, 0],
            [$tag . '%_!\\ C', 1, 1],
            [$tag . 'other', 1, 0],
        ] as [$name, $sex, $deleted]) {
            $db->createCommand()->insert(Resident::tableName(), [
                'resident_name' => $name, 'birth_place' => $name,
                'father_name' => $name, 'mother_name' => $name,
                'sex_code' => $sex, 'is_deleted' => $deleted,
                'created_at' => '2026-01-01 00:00:00',
                'uuid' => bin2hex(random_bytes(16)),
            ])->execute();
            $ids[] = (int) $db->getLastInsertID();
        }
        foreach (array_slice(array_keys(ResidentExportForm::PRIMARY_FIELDS), 0, 4) as $field) {
            $form = $this->form($field, $tag . '%_!\\');
            $this->assertSame(3, $form->preview()['residentCount']);
            $form->sex_code = 1;
            $this->assertSame(2, $form->preview()['residentCount']);
            $this->assertSame([$ids[2], $ids[0]], array_map(
                'intval', $form->exportQuery()->select('id')->column()
            ));
            $form->marital_status = ResidentSearch::UNKNOWN_MARITAL_STATUS;
            $this->assertSame(2, $form->preview()['residentCount']);
        }
        $form = $this->form('resident_name', $tag . '%_!\\');
        $previous = Yii::$app->params;
        try {
            Yii::$app->params['residentExportMaxRows'] = 1;
            $preview = $form->preview();
            $this->assertSame(2, $preview['residentCount']);
            $this->assertTrue($preview['countIsLowerBound']);
            $this->assertFalse($preview['allowed']);
            $this->assertCount(2, $form->exportQuery()->all());
            Yii::$app->params['residentExportMaxRows'] = 1000;
            Yii::$app->params['residentExportMaxCells'] = 10;
            $this->assertSame(1, $form->dimensions(0)['maxResidents']);
            $this->assertCount(2, $form->exportQuery()->all());
        } finally {
            Yii::$app->params = $previous;
        }
        $form->rangeStart = $form->rangeEnd = $tag . '-missing';
        $this->assertSame(0, $form->preview()['residentCount']);
        $this->assertFalse($form->preview()['allowed']);
    }
}
