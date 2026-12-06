<?php

namespace backend\components;

use backend\models\ResidentExportForm;
use common\helpers\BloodTypeHelper;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\helpers\SexCodeHelper;
use common\models\Resident;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Yii;

/** Create a bounded, read-only workbook. Never return a partial export. */
final class ResidentExport
{
    public function build(ResidentExportForm $form): Spreadsheet
    {
        // Recheck current data before allocating a workbook.
        if (!$form->preview()['allowed']) {
            throw new \DomainException('Resident export is empty or exceeds its budget.');
        }
        $query = $form->exportQuery();
        $max = $form->dimensions(0)['maxResidents'];
        $batchSize = min($form->limits()['residentExportBatchSize'], $max + 1);
        $workbook = new Spreadsheet();
        try {
            $sheet = $workbook->getActiveSheet()->setTitle('Residents');
            $labels = (new Resident())->attributeLabels();
            $columns = $form->selectedColumns;
            $sheet->setCellValueExplicit('A1', Yii::t('backend', 'No'), DataType::TYPE_STRING);
            $sheet->getColumnDimension('A')->setWidth(8);
            foreach ($columns as $index => $field) {
                $column = Coordinate::stringFromColumnIndex($index + 2);
                $sheet->setCellValueExplicit($column . '1', $labels[$field], DataType::TYPE_STRING);
                $sheet->getColumnDimension($column)->setWidth($field === 'notes' ? 45 : 24);
            }

            $codes = [
                'sex_code' => SexCodeHelper::getList(),
                'blood_type' => BloodTypeHelper::getList(),
                'marital_status' => MaritalStatusHelper::getList(),
                'life_status' => LifeStatusHelper::getList(),
            ];
            // Use one bounded SQL result. MySQL cannot run eager-loading queries
            // on the same connection while an unbuffered batch cursor is open.
            // Fetch batches of models from the buffered result without N+1.
            $count = 0;
            foreach ($query->each($batchSize) as $resident) {
                if (++$count > $max) {
                    throw new \DomainException('Resident export exceeds its budget.');
                }
                $row = $count + 1;
                $sheet->setCellValueExplicit('A' . $row, $count, DataType::TYPE_NUMERIC);
                foreach ($columns as $index => $field) {
                    $value = $resident->$field;
                    if ($value !== null && isset($codes[$field])) {
                        $value = $codes[$field][$value] ?? null;
                    } elseif ($value !== null && isset(ResidentExportForm::RELATIONS[$field])) {
                        $relation = ResidentExportForm::RELATIONS[$field];
                        $value = $resident->$relation?->title;
                    }
                    if ($value !== null) {
                        $cell = Coordinate::stringFromColumnIndex($index + 2) . $row;
                        $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
                    }
                }
            }
            if (!$form->dimensions($count)['allowed']) {
                throw new \DomainException('Resident export is empty or exceeds its budget.');
            }
            $lastColumn = Coordinate::stringFromColumnIndex(count($columns) + 1);
            $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            $sheet->setAutoFilter('A1:' . $lastColumn . ($count + 1));
            return $workbook;
        } catch (\Throwable $exception) {
            $workbook->disconnectWorksheets();
            throw $exception;
        }
    }
}
