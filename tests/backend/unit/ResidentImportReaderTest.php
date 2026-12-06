<?php

namespace tests\backend\unit;

use backend\components\ResidentImportReader;
use backend\components\ResidentImportTemplate;
use Codeception\Test\Unit;
use common\models\Resident;
use common\models\Religion;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ResidentImportReaderTest extends Unit
{
    private function read(callable $fill): array
    {
        $book = (new ResidentImportTemplate())->build([]);
        $file = tempnam(sys_get_temp_dir(), 'resident-read-');
        $this->assertNotFalse($file);
        try {
            $fill($book->getActiveSheet());
            (new Xlsx($book))->save($file);
            return (new ResidentImportReader())->validate($file);
        } finally {
            $book->disconnectWorksheets();
            unlink($file);
        }
    }

    public function testValidRowsAndBlankRowNumberingWithoutWrites(): void
    {
        $before = Resident::find()->withDeleted()->count();
        $result = $this->read(static function ($sheet): void {
            $sheet->setCellValue('C2', 'Synthetic resident one');
            $sheet->setCellValue('D2', '1 - Male');
            $sheet->setCellValueExplicit('F2', '2000-01-01', DataType::TYPE_STRING);
            $sheet->setCellValue('C4', 'Synthetic resident two');
            $sheet->setCellValue('A2', 900);
            $sheet->setCellValue('A4', 900);
            $sheet->setCellValue('A5', 901);
        });
        $this->assertSame([], $result['errors']);
        $this->assertSame(2, $result['valid']);
        $this->assertSame([2, 4], array_column($result['rows'], 'excelRow'));
        $this->assertSame([1, 2], array_column($result['rows'], 'number'));
        $this->assertSame(1, $result['rows'][0]['attributes']['sex_code']);
        $this->assertArrayNotHasKey('No', $result['rows'][0]['attributes']);
        $this->assertSame(ResidentImportTemplate::columns(), array_keys($result['rows'][0]['attributes']));
        $this->assertSame($before, Resident::find()->withDeleted()->count());
    }

    public function testCollectsErrorsAndMarksBothDuplicateRows(): void
    {
        $result = $this->read(static function ($sheet): void {
            $sheet->setCellValueExplicit('B2', '0123456789012345', DataType::TYPE_STRING);
            $sheet->setCellValue('D2', '999');
            $sheet->setCellValue('F2', '2020-02-30');
            $sheet->setCellValueExplicit('B4', '0123456789012345', DataType::TYPE_STRING);
            $sheet->setCellValue('C4', '=1+1');
            $sheet->setCellValueExplicit('B5', 1234567890123456, DataType::TYPE_NUMERIC);
            $sheet->setCellValue('C5', 'Synthetic numeric NIK');
        });
        $this->assertSame(3, $result['total']);
        $this->assertSame(3, $result['invalid']);
        $this->assertSame(0, $result['valid']);
        $pairs = array_map(static fn ($error) => [$error['excelRow'], $error['field']], $result['errors']);
        foreach ([[2, 'resident_name'], [2, 'sex_code'], [2, 'birth_date'], [2, 'identity_number'],
            [4, 'identity_number'], [4, 'resident_name'], [5, 'identity_number']] as $pair) {
            $this->assertContains($pair, $pairs);
        }
    }

    public function testDatabaseDuplicatesAndInactiveReferencesWithoutWrites(): void
    {
        $db = Resident::getDb();
        $transaction = $db->beginTransaction();
        try {
            $nik = '9' . str_pad((string) random_int(0, 999999999999999), 15, '0', STR_PAD_LEFT);
            $existing = new Resident(['resident_name' => 'Synthetic existing resident', 'identity_number' => $nik]);
            $this->assertTrue($existing->save());
            $this->assertTrue($existing->softDelete());
            $religion = new Religion(['title' => 'Synthetic import reference ' . bin2hex(random_bytes(4))]);
            $this->assertTrue($religion->save());
            $this->assertTrue($religion->softDelete());
            $before = Resident::find()->withDeleted()->count();
            $result = $this->read(static function ($sheet) use ($nik, $religion): void {
                $sheet->setCellValueExplicit('B2', $nik, DataType::TYPE_STRING);
                $sheet->setCellValue('C2', 'Synthetic duplicate');
                $sheet->setCellValue('H2', (string) $religion->id);
            });
            $this->assertSame(1, $result['invalid']);
            $this->assertSame(0, $result['valid']);
            $this->assertContains('identity_number', array_column($result['errors'], 'field'));
            $this->assertContains('religion_id', array_column($result['errors'], 'field'));
            $this->assertSame($before, Resident::find()->withDeleted()->count());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testLimitsAndHeaders(): void
    {
        $empty = $this->read(static function ($sheet): void {});
        $this->assertNotEmpty($empty['errors']);
        $bad = $this->read(static function ($sheet): void {
            $sheet->setCellValue('B1', 'created_at');
        });
        $this->assertNotEmpty($bad['errors']);
        $maximum = $this->read(static function ($sheet): void {
            for ($row = 2; $row <= 501; $row++) {
                $sheet->setCellValue('C' . $row, 'Synthetic resident ' . $row);
            }
        });
        $this->assertSame(500, $maximum['valid']);
        $this->assertSame([], $maximum['errors']);
        $over = $this->read(static function ($sheet): void {
            for ($row = 2; $row <= 502; $row++) {
                $sheet->setCellValue('C' . $row, 'Synthetic resident ' . $row);
            }
        });
        $this->assertNotEmpty($over['errors']);
        $this->assertSame([], $over['rows']);
    }

    public function testRejectsOversizedDimensionsAndUnsafeArchiveParts(): void
    {
        $this->assertNotEmpty($this->read(static function ($sheet): void {
            $sheet->setCellValue('R2', 'Unexpected column');
        })['errors']);
        $this->assertNotEmpty($this->read(static function ($sheet): void {
            $sheet->setCellValue('C2001', 'Sparse row');
        })['errors']);

        foreach (['xl/externalLinks/externalLink1.xml', 'xl/vbaProject.bin', '../escape.xml', 'xl/oversized.xml'] as $part) {
            $book = (new ResidentImportTemplate())->build([]);
            $file = tempnam(sys_get_temp_dir(), 'resident-archive-');
            $this->assertNotFalse($file);
            try {
                $book->getActiveSheet()->setCellValue('C2', 'Synthetic archive test');
                (new Xlsx($book))->save($file);
                $zip = new \ZipArchive();
                $this->assertTrue($zip->open($file));
                $this->assertTrue($zip->addFromString($part, $part === 'xl/oversized.xml'
                    ? str_repeat('x', 20000001) : 'untrusted'));
                $this->assertTrue($zip->close());
                $report = (new ResidentImportReader())->validate($file);
                $this->assertNotEmpty($report['errors']);
                $this->assertSame([], $report['rows']);
            } finally {
                $book->disconnectWorksheets();
                unlink($file);
            }
        }
    }

    public function testRejectsNonWorkbook(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'resident-invalid-');
        $this->assertNotFalse($file);
        try {
            file_put_contents($file, 'not a workbook');
            $this->assertNotEmpty((new ResidentImportReader())->validate($file)['errors']);
        } finally {
            unlink($file);
        }
    }
}
