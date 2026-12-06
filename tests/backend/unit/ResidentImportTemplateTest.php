<?php

namespace tests\backend\unit;

use backend\components\ResidentImportTemplate;
use Codeception\Test\Unit;
use common\models\Resident;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;

class ResidentImportTemplateTest extends Unit
{
    public function testWorkbookContractAndRoundTrip(): void
    {
        $expected = [
            'identity_number', 'resident_name', 'sex_code', 'birth_place', 'birth_date',
            'blood_type', 'religion_id', 'education_id', 'occupation_id', 'income_id',
            'nationality_id', 'passport_number', 'stay_permit_number', 'father_name',
            'mother_name', 'notes',
        ];
        $this->assertSame($expected, ResidentImportTemplate::columns());
        $this->assertSame(['No', ...$expected], ResidentImportTemplate::headers());
        $this->assertSame([], array_values(array_diff($expected, (new Resident())->safeAttributes())));
        $workbook = (new ResidentImportTemplate())->build([
            'religion_id' => [42 => 'Synthetic religion'],
            'education_id' => [7 => '=literal label'],
        ]);
        $file = tempnam(sys_get_temp_dir(), 'resident-template-');
        $this->assertNotFalse($file);
        try {
            $this->assertSame(['Residents', 'Instructions', 'References'], $workbook->getSheetNames());
            $data = $workbook->getActiveSheet();
            $this->assertSame([['No', ...$expected]], $data->rangeToArray('A1:Q1'));
            $this->assertSame(1, $data->getCell('A2')->getValue());
            $this->assertSame(500, $data->getCell('A501')->getValue());
            $this->assertNull($data->getCell('B2')->getValue());
            $this->assertNull($data->getCell('Q501')->getValue());
            $data->setCellValueExplicit('B2', '0123456789012345', DataType::TYPE_STRING);
            (new Writer($workbook))->save($file);
            $loaded = (new Reader())->load($file);
            try {
                $data = $loaded->getSheetByName('Residents');
                $this->assertSame([['No', ...$expected]], $data->rangeToArray('A1:Q1'));
                $this->assertSame('0123456789012345', $data->getCell('B2')->getValue());
                foreach (['B2', 'B501', 'F2', 'M2', 'N501'] as $cell) {
                    $this->assertSame(NumberFormat::FORMAT_TEXT, $data->getStyle($cell)->getNumberFormat()->getFormatCode());
                }
                foreach (['D2', 'D501', 'G2', 'H2', 'I501'] as $cell) {
                    $this->assertSame(DataValidation::TYPE_LIST, $data->getDataValidation($cell)->getType());
                }
                $this->assertSame('resident_religion_id', $data->getDataValidation('H2')->getFormula1());
                $refs = $loaded->getSheetByName('References');
                $this->assertSame('42 - Synthetic religion', $refs->getCell('C2')->getValue());
                $this->assertSame('7 - =literal label', $refs->getCell('D2')->getValue());
                $this->assertSame(DataType::TYPE_STRING, $refs->getCell('D2')->getDataType());
                $this->assertSame('Yes', $loaded->getSheetByName('Instructions')->getCell('B12')->getValue());
            } finally {
                $loaded->disconnectWorksheets();
            }
        } finally {
            $workbook->disconnectWorksheets();
            unlink($file);
        }
    }
}
