<?php

namespace backend\components;

use common\helpers\BloodTypeHelper;
use common\helpers\SexCodeHelper;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/** The explicit workbook contract shared by the template and future import reader. */
final class ResidentImportTemplate
{
    public const MAX_ROWS = 500;
    public const MAX_FILE_BYTES = 5000000;
    public const DATA_SHEET = 'Residents';

    private const FORMATS = [
        'identity_number' => 'Text: exactly 16 digits; unique, including deleted residents.',
        'resident_name' => 'Required text; maximum 200 characters.',
        'sex_code' => 'Choose a code and label from References.',
        'birth_place' => 'Text; maximum 100 characters.',
        'birth_date' => 'Text: YYYY-MM-DD; valid date, not in the future.',
        'blood_type' => 'Choose a code and label from References.',
        'religion_id' => 'Choose an active reference from References.',
        'education_id' => 'Choose an active reference from References.',
        'occupation_id' => 'Choose an active reference from References.',
        'income_id' => 'Choose an active reference from References.',
        'nationality_id' => 'Choose an active reference from References.',
        'passport_number' => 'Text; maximum 50 characters.',
        'stay_permit_number' => 'Text; maximum 50 characters.',
        'father_name' => 'Text; maximum 150 characters.',
        'mother_name' => 'Text; maximum 150 characters.',
        'notes' => 'Text.',
    ];

    public static function columns(): array
    {
        return array_keys(self::FORMATS);
    }

    /** Workbook headers include a display-only sequence column, not a Resident attribute. */
    public static function headers(): array
    {
        return ['No', ...self::columns()];
    }

    /** @param array<string, array<int, string>> $referenceOptions Current active options. */
    public function build(array $referenceOptions): Spreadsheet
    {
        $options = [
            'sex_code' => SexCodeHelper::getList(),
            'blood_type' => BloodTypeHelper::getList(),
        ];
        foreach (['religion_id', 'education_id', 'occupation_id', 'income_id', 'nationality_id'] as $field) {
            $options[$field] = $referenceOptions[$field] ?? [];
        }

        $workbook = new Spreadsheet();
        $data = $workbook->getActiveSheet()->setTitle(self::DATA_SHEET);
        $instructions = $workbook->createSheet()->setTitle('Instructions');
        $references = $workbook->createSheet()->setTitle('References');
        $lastRow = self::MAX_ROWS + 1;
        $data->freezePane('A2');
        $data->getStyle("B2:Q{$lastRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $data->getStyle('A1:Q1')->getFont()->setBold(true);
        $instructions->fromArray([
            ['Resident import template'],
            ['Enter 1–500 residents; leave optional values blank. Do not change sheet names or headers.'],
            ['Use text for identifiers and dates. Do not use formulas or paste numeric NIK values.'],
            ['For coded fields choose a listed code - label, or enter its exact integer code.'],
            ['References reflect active choices at download time; the server checks current data.'],
            ['Only new residents are accepted. Existing NIK values are rejected.'],
            ['Residents without NIK can be duplicated if a new batch is uploaded again.'],
            ['Maximum upload size: 5 MB. Validate all rows before confirming import.'],
            ['Column', 'Required', 'Format'],
        ], null, 'A1', true);
        $instructions->getStyle('A9:C9')->getFont()->setBold(true);
        $instructions->getColumnDimension('A')->setWidth(32);
        $instructions->getColumnDimension('B')->setWidth(14);
        $instructions->getColumnDimension('C')->setWidth(75);
        $instructions->freezePane('A10');

        $data->setCellValueExplicit('A1', 'No', DataType::TYPE_STRING);
        $data->getColumnDimension('A')->setWidth(8);
        for ($row = 2; $row <= $lastRow; $row++) {
            $data->setCellValue('A' . $row, $row - 1);
        }
        $instructions->fromArray(['No', 'No', 'Display only; ignored during import. Rows with only a number are blank.'], null, 'A10', true);

        $referenceColumn = 1;
        foreach (self::FORMATS as $field => $format) {
            $column = Coordinate::stringFromColumnIndex(array_search($field, self::columns(), true) + 2);
            $data->setCellValueExplicit($column . '1', $field, DataType::TYPE_STRING);
            $data->getColumnDimension($column)->setWidth(max(18, strlen($field) + 4));
            $instructionRow = array_search($field, self::columns(), true) + 11;
            $instructions->fromArray([$field, $field === 'resident_name' ? 'Yes' : 'No', $format], null, 'A' . $instructionRow, true);

            if (!array_key_exists($field, $options)) {
                continue;
            }
            $refColumn = Coordinate::stringFromColumnIndex($referenceColumn++);
            $references->setCellValueExplicit($refColumn . '1', $field, DataType::TYPE_STRING);
            $references->getColumnDimension($refColumn)->setWidth(40);
            $refRow = 2;
            foreach ($options[$field] as $id => $label) {
                $references->setCellValueExplicit($refColumn . $refRow++, $id . ' - ' . $label, DataType::TYPE_STRING);
            }
            if ($refRow === 2) {
                continue;
            }
            $rangeName = 'resident_' . $field;
            $range = '$' . $refColumn . '$2:$' . $refColumn . '$' . ($refRow - 1);
            $workbook->addNamedRange(new NamedRange($rangeName, $references, $range));
            $validation = new DataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setAllowBlank(true);
            $validation->setShowDropDown(true);
            // Permit direct integer-code entry; server-side validation remains authoritative.
            $validation->setShowErrorMessage(false);
            $validation->setFormula1($rangeName);
            for ($row = 2; $row <= $lastRow; $row++) {
                $data->setDataValidation($column . $row, clone $validation);
            }
        }
        $references->freezePane('A2');
        $references->getStyle('A1:G1')->getFont()->setBold(true);
        $workbook->setActiveSheetIndex(0);
        return $workbook;
    }
}
