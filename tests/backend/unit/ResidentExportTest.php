<?php

namespace tests\backend\unit;

use backend\components\ResidentExport;
use backend\models\ResidentExportForm;
use Codeception\Test\Unit;
use common\helpers\SexCodeHelper;
use common\models\Religion;
use common\models\Resident;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use Yii;

class ResidentExportTest extends Unit
{
    public function testWorkbookRoundTripAndSelectedColumns(): void
    {
        $prefix = 'Export-' . bin2hex(random_bytes(8));
        $religion = new Religion(['title' => '=Synthetic ' . $prefix]);
        $this->assertTrue($religion->save(), json_encode($religion->errors));
        $resident = new Resident([
            'resident_name' => $prefix,
            'identity_number' => '0' . (string) random_int(100000000000000, 999999999999999),
            'sex_code' => SexCodeHelper::MALE,
            'religion_id' => $religion->id,
            'notes' => '=1+1',
        ]);
        $this->assertTrue($resident->save(), json_encode($resident->errors));
        $form = new ResidentExportForm([
            'primaryField' => 'resident_name', 'rangeStart' => $prefix, 'rangeEnd' => $prefix,
            'selectedColumns' => ['notes', 'religion_id', 'identity_number', 'sex_code', 'resident_name', 'birth_place'],
        ]);
        $workbook = (new ResidentExport())->build($form);
        $file = tempnam(sys_get_temp_dir(), 'resident-export-');
        $this->assertNotFalse($file);
        try {
            (new Writer($workbook))->save($file);
            $loaded = (new Reader())->load($file);
            try {
                $sheet = $loaded->getActiveSheet();
                $labels = $resident->attributeLabels();
                $this->assertSame(['No', ...array_map(static fn ($key) => $labels[$key], $form->selectedColumns)],
                    $sheet->rangeToArray('A1:G1')[0]);
                $this->assertSame(2, $sheet->getHighestRow());
                $this->assertSame('G', $sheet->getHighestColumn());
                $this->assertSame(1, $sheet->getCell('A2')->getValue());
                $this->assertSame($resident->identity_number, $sheet->getCell('C2')->getValue());
                $this->assertSame(SexCodeHelper::getLabel(1), $sheet->getCell('D2')->getValue());
                $this->assertNull($sheet->getCell('E2')->getValue());
                $this->assertSame($religion->title, $sheet->getCell('F2')->getValue());
                $this->assertSame('=1+1', $sheet->getCell('G2')->getValue());
                foreach (['C2', 'F2', 'G2'] as $cell) {
                    $this->assertSame(DataType::TYPE_STRING, $sheet->getCell($cell)->getDataType());
                }
                $this->assertSame('A2', $sheet->getFreezePane());
                $this->assertSame('A1:G2', $sheet->getAutoFilter()->getRange());
                $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
            } finally {
                $loaded->disconnectWorksheets();
            }
        } finally {
            $workbook->disconnectWorksheets();
            unlink($file);
        }
    }

    public function testEmptyAndChangedBudgetRejectDownload(): void
    {
        $prefix = 'Export-limit-' . bin2hex(random_bytes(8));
        $form = new ResidentExportForm(['primaryField' => 'resident_name', 'rangeStart' => $prefix, 'rangeEnd' => $prefix]);
        try {
            (new ResidentExport())->build($form);
            $this->fail('Empty export should be rejected.');
        } catch (\DomainException $exception) {
            $this->assertFalse($form->preview()['allowed']);
        }
        $previous = Yii::$app->params;
        try {
            Yii::$app->params['residentExportMaxRows'] = 1;
            $first = new Resident(['resident_name' => $prefix . ' A']);
            $this->assertTrue($first->save(), json_encode($first->errors));
            $this->assertTrue($form->preview()['allowed']);
            $second = new Resident(['resident_name' => $prefix . ' B']);
            $this->assertTrue($second->save(), json_encode($second->errors));
            $this->expectException(\DomainException::class);
            (new ResidentExport())->build($form);
        } finally {
            Yii::$app->params = $previous;
        }
    }
}
